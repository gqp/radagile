<?php

namespace App\Services;

use App\Models\QuestionCategory;
use App\Models\User;
use App\Services\Ai\Ai;
use App\Services\Ai\AiUnavailableException;

class AiQuestionGenerator
{
    /**
     * Generate a single assessment question with a 0-4 maturity rubric via the
     * Anthropic API.
     *
     * @return array{text?: string, tip_0?: string, tip_1?: string, tip_2?: string, tip_3?: string, tip_4?: string, error?: string, status?: int}
     */
    public function __construct(private Ai $ai) {}

    private const RUBRIC_PROPS = [
        'tip_0' => ['type' => 'string', 'description' => 'Concrete 1-2 sentence description of what this looks like at score 0'],
        'tip_1' => ['type' => 'string', 'description' => 'What this looks like at score 1'],
        'tip_2' => ['type' => 'string', 'description' => 'What this looks like at score 2'],
        'tip_3' => ['type' => 'string', 'description' => 'What this looks like at score 3'],
        'tip_4' => ['type' => 'string', 'description' => 'What this looks like at score 4'],
    ];

    /**
     * Generate a single assessment question with a 0-4 maturity rubric.
     *
     * @return array{text?: string, tip_0?: string, tip_1?: string, tip_2?: string, tip_3?: string, tip_4?: string, error?: string, status?: int}
     */
    public function generate(User $user, string $description, ?string $category = null, ?string $framework = null, ?int $teamId = null): array
    {
        $categoryContext = $category ? "Category: {$category}" : '';
        $frameworkContext = $framework ? "Framework context: {$framework}" : '';

        $prompt = <<<PROMPT
You are an expert in agile team maturity assessment design. Generate a single high-quality assessment question based on the following:

Competency to assess: {$description}
{$categoryContext}
{$frameworkContext}

The question will be answered by team members rating their own team on a 0–4 maturity scale:
- 0 = Not doing this at all
- 1 = Aware / beginning to explore
- 2 = Developing / inconsistently practicing
- 3 = Competent / consistently practicing
- 4 = Exemplary / mastery, actively improving and coaching others

Write one clear question a team member can honestly rate their team on (e.g. "How consistently does our team..." or "To what degree does our team...") and a description for each score.

Guidelines:
- Each tip level must clearly differentiate from adjacent levels
- Tips should describe observable team behaviours, not abstract concepts
- Keep tips concise and specific — avoid vague language like "does well" or "understands"
PROMPT;

        try {
            $result = $this->ai->generate($user, 'questions', $prompt, [
                'teamId' => $teamId,
                'maxTokens' => 3000,
                'timeout' => 30.0,
                'schema' => [
                    'type' => 'object',
                    'properties' => ['text' => ['type' => 'string']] + self::RUBRIC_PROPS,
                    'required' => ['text', 'tip_0', 'tip_1', 'tip_2', 'tip_3', 'tip_4'],
                    'additionalProperties' => false,
                ],
            ]);
        } catch (AiUnavailableException $e) {
            return ['error' => $e->getMessage(), 'status' => 503];
        }

        return $result['data'];
    }

    /**
     * Generate a full set of assessment questions from an assembled team
     * context (see AssessmentContextBuilder::build()), each resolving to
     * either a reused candidate question or a freshly-drafted one.
     *
     * @return array{questions?: array<int, array{source: string, ref?: string, text?: string, category?: string, tips?: array}>, error?: string, status?: int}
     */
    public function generateBatch(User $user, array $context, ?string $userNote = null, int $count = 8): array
    {
        $prompt = $this->buildBatchPrompt($context, $userNote, $count);

        try {
            $result = $this->ai->generate($user, 'questions', $prompt, [
                'teamId' => $context['team']['id'] ?? null,
                'maxTokens' => 12000,
                'timeout' => 90.0,
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'questions' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'kind' => ['type' => 'string', 'enum' => ['candidate', 'new']],
                                    'candidate_ref' => ['type' => 'string', 'description' => 'For kind "candidate": the ref, e.g. C3. Otherwise empty.'],
                                    'text' => ['type' => 'string', 'description' => 'For kind "new": the question. Otherwise empty.'],
                                    'category' => ['type' => 'string', 'description' => 'For kind "new": the category. Otherwise empty.'],
                                ] + self::RUBRIC_PROPS,
                                'required' => ['kind', 'candidate_ref', 'text', 'category', 'tip_0', 'tip_1', 'tip_2', 'tip_3', 'tip_4'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'required' => ['questions'],
                    'additionalProperties' => false,
                ],
            ]);
        } catch (AiUnavailableException $e) {
            return ['error' => $e->getMessage(), 'status' => 503];
        }

        $questions = $this->normalizeBatch($result['data']['questions'] ?? []);

        // One malformed entry shouldn't waste the whole call, but if most of
        // it came back unusable, treat it as a failure.
        if (count($questions) < max(1, (int) floor($count / 2))) {
            return ['error' => 'The AI assistant gave an incomplete answer. Please try again.', 'status' => 500];
        }

        return ['questions' => $questions];
    }

    private function buildBatchPrompt(array $context, ?string $userNote, int $count): string
    {
        $team = $context['team'];
        $history = $context['history'];
        $churn = $context['churn'];
        $candidates = $context['candidates'];

        if ($history['has_history']) {
            $weak = $history['weakest_category']
                ? " The weakest area is \"{$history['weakest_category']['name']}\" (scoring {$history['weakest_category']['score']}/4)."
                : '';
            $historyBlock = "Maturity history: overall {$history['overall']}/4 ({$history['overall_band']})"
                .($history['trend'] ? ", trending {$history['trend']}" : '').".{$weak}"
                .' Prioritize drafting NEW questions that directly probe the weak area, even over reusing candidate questions below.';
        } else {
            $historyBlock = 'This team has no assessment history yet (cold start) — there is no performance '
                .'signal to calibrate fresh questions against. Prefer selecting strong existing candidate '
                .'questions over inventing new ones, unless no good candidate match exists for a needed category.';
        }

        $churnBlock = '';
        if (! empty($churn['applicable']) && ! empty($churn['is_high_churn'])) {
            $pct = round($churn['ratio'] * 100);
            $churnBlock = "\nMembership churn: {$churn['members_joined_after_last_assessment']} of "
                ."{$churn['total_members']} current members ({$pct}%) joined after the team's last assessment. "
                .'Lean toward re-establishing foundational/baseline context rather than assuming continuity with prior results.';
        }

        $userNoteBlock = $userNote ? "\nAdditional focus requested by the user: {$userNote}" : '';

        // Only the team's own practices (framework defaults or its choice).
        if (! empty($team['practices'])) {
            $categoryGuidance = 'This team practices: '.implode(', ', $team['practices']).'. '
                .'Every question must belong to one of these categories, spelled exactly as written; '
                .'do not use or invent any other category.';
        }

        $existingCategoryNames = QuestionCategory::cached()->pluck('name');
        $categoryGuidance ??= $existingCategoryNames->isNotEmpty()
            ? 'Existing categories in the library: '.$existingCategoryNames->implode(', ').'. '
                .'For new questions, reuse one of these exactly (same spelling) when the question genuinely fits one; '
                .'only invent a new short category label when none of the existing ones fit.'
            : '';

        if (! empty($candidates)) {
            $lines = array_map(
                fn ($c) => "[{$c['ref']}] ({$c['category']}) {$c['text']}",
                $candidates
            );
            $candidateBlock = 'Candidate questions already used by other teams with the same framework/domain '
                ."(reuse one by reference instead of writing new text where it's a strong fit):\n".implode("\n", $lines);
        } else {
            $candidateBlock = 'No candidate questions are available from other teams — draft all questions as new.';
        }

        return <<<PROMPT
You are an expert in agile team maturity assessment design. Draft a full set of {$count} assessment questions for the following team, each with a 0–4 maturity rubric.

Team: {$team['name']}
Framework: {$team['framework']}
Domain: {$team['domain']}
Team size: {$team['size']}

{$historyBlock}{$churnBlock}{$userNoteBlock}

{$candidateBlock}

{$categoryGuidance}

Each question will be answered by team members rating their own team on a 0–4 maturity scale:
- 0 = Not doing this at all
- 1 = Aware / beginning to explore
- 2 = Developing / inconsistently practicing
- 3 = Competent / consistently practicing
- 4 = Exemplary / mastery, actively improving and coaching others

For each entry, either reuse a listed candidate (kind "candidate" with its candidate_ref, other fields empty) or write a new question (kind "new" with text, category and a description for each score 0-4).

Guidelines:
- Return exactly {$count} entries
- Never invent a candidate ref that wasn't listed above
- Do not repeat the same underlying competency across two entries, whether candidate or new
- Each tip level must clearly differentiate from adjacent levels; describe observable team behaviours, not abstract concepts
- Prefer diversity across categories where the team's context doesn't point to a specific focus area
PROMPT;
    }

    private function normalizeBatch(array $rawQuestions): array
    {
        $normalized = [];

        foreach ($rawQuestions as $entry) {
            if (($entry['kind'] ?? null) === 'candidate' && ! empty($entry['candidate_ref'])) {
                $normalized[] = ['source' => 'candidate', 'ref' => $entry['candidate_ref']];

                continue;
            }

            if (($entry['kind'] ?? null) === 'new' && ! empty($entry['text']) && ! empty($entry['category']) && ! empty($entry['tip_0'])) {
                $normalized[] = [
                    'source' => 'new',
                    'text' => $entry['text'],
                    'category' => $entry['category'],
                    'tips' => ['0' => $entry['tip_0'], '1' => $entry['tip_1'] ?? '', '2' => $entry['tip_2'] ?? '', '3' => $entry['tip_3'] ?? '', '4' => $entry['tip_4'] ?? ''],
                ];
            }
            // anything else is skipped
        }

        return $normalized;
    }
}
