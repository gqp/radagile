<?php

namespace App\Services\Ai;

use App\Models\AiFeedback;
use App\Models\AiUsage;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * "What should we work on next?" for a closed assessment: a short summary,
 * strengths, 2-3 focus areas with a concrete next step and what the next
 * level looks like, and questions for the team's next retro.
 *
 * Built only from scores (team members' averages, change since the team's
 * previous assessment, lowest questions with their next-level guide): no
 * names or comments are sent. Results can't change once closed, so it's
 * generated once per assessment (ai_feedback) and shown to the whole team
 * free afterwards.
 */
class ResultsFeedback
{
    public function __construct(private Ai $ai) {}

    public static function offered(User $user): bool
    {
        return Ai::enabled('feedback') && Ai::planAllows($user, 'feedback');
    }

    /** Saved feedback for this assessment, if any (shown without a click). */
    public static function saved(Assessment $assessment): ?array
    {
        return AiFeedback::where('assessment_id', $assessment->id)->value('content');
    }

    /**
     * @return array{feedback: array, shared: bool}
     *
     * @throws AiUnavailableException
     */
    public function feedback(User $user, Assessment $assessment): array
    {
        if (! self::offered($user)) {
            throw new AiUnavailableException("Results feedback isn't available on your plan right now.");
        }

        if ($saved = AiFeedback::where('assessment_id', $assessment->id)->first()) {
            AiUsage::create([
                'user_id' => $user->id, 'team_id' => $assessment->team_id, 'feature' => 'feedback',
                'model' => $saved->model, 'status' => 'shared', 'cost_usd' => 0,
            ]);

            return ['feedback' => $saved->content, 'shared' => true];
        }

        $summary = $this->summary($assessment);
        if ($summary['answered'] === 0) {
            throw new AiUnavailableException('There are no team answers to give feedback on yet.');
        }

        $result = $this->ai->generate($user, 'feedback', $this->prompt($summary), [
            'teamId' => $assessment->team_id,
            'maxTokens' => 4000,
            'timeout' => 45.0,
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'summary' => ['type' => 'string', 'description' => '2-3 sentences: where the team is overall and the most important theme.'],
                    'strengths' => [
                        'type' => 'array',
                        'description' => '1-2 things the team does well, from the highest scores.',
                        'items' => [
                            'type' => 'object',
                            'properties' => ['area' => ['type' => 'string'], 'why' => ['type' => 'string']],
                            'required' => ['area', 'why'], 'additionalProperties' => false,
                        ],
                    ],
                    'focus_areas' => [
                        'type' => 'array',
                        'description' => '2-3 areas to improve, most impactful first.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'area' => ['type' => 'string', 'description' => 'Short name, usually a category or question theme.'],
                                'why' => ['type' => 'string', 'description' => 'What the scores show, in one or two sentences.'],
                                'next_step' => ['type' => 'string', 'description' => 'One small, concrete thing the team can try in the next couple of weeks, in this framework\'s terms.'],
                                'next_level' => ['type' => 'string', 'description' => 'What it looks like when the team reaches the next score level.'],
                            ],
                            'required' => ['area', 'why', 'next_step', 'next_level'], 'additionalProperties' => false,
                        ],
                    ],
                    'retro_questions' => [
                        'type' => 'array',
                        'description' => '2-3 open questions the team could discuss in its next retrospective.',
                        'items' => ['type' => 'string'],
                    ],
                ],
                'required' => ['summary', 'strengths', 'focus_areas', 'retro_questions'],
                'additionalProperties' => false,
            ],
        ]);

        $content = $result['data'];
        $content['focus_areas'] = array_slice($content['focus_areas'] ?? [], 0, 3);
        $content['strengths'] = array_slice($content['strengths'] ?? [], 0, 2);

        AiFeedback::create([
            'assessment_id' => $assessment->id,
            'content' => $content,
            'model' => (string) config('services.anthropic.model'),
        ]);

        return ['feedback' => $content, 'shared' => false];
    }

    /** Scores only: no names, no comments. */
    private function summary(Assessment $assessment): array
    {
        $assessment->loadMissing(['team.framework', 'team.domain', 'team.members', 'questions.question.category', 'responses.question.category']);
        $team = $assessment->team;
        $memberResponses = $assessment->responses->where('respondent_type', 'member');

        $categoryAverages = fn (Collection $responses) => $responses
            ->groupBy(fn ($r) => $r->question?->category?->name ?? 'Other')
            ->map(fn ($rs) => round($rs->avg('score'), 1))
            ->sortKeys();

        $previous = Assessment::where('team_id', $team->id)
            ->where('status', 'closed')
            ->where('id', '!=', $assessment->id)
            ->where('created_at', '<', $assessment->created_at)
            ->latest('created_at')
            ->with('responses.question.category')
            ->first();

        $questions = $memberResponses->groupBy('question_id')->map(function ($rs) {
            $q = $rs->first()->question;
            $avg = round($rs->avg('score'), 1);
            $current = (int) floor($avg);
            $next = min(4, $current + 1);

            return [
                'text' => $q->text,
                'category' => $q->category?->name,
                'avg' => $avg,
                'current_level' => $q->{"tip_{$current}"},
                'next_level' => $current < 4 ? $q->{"tip_{$next}"} : null,
            ];
        })->sortBy('avg')->values();

        return [
            'framework' => $team->framework?->name,
            'domain' => $team->domain?->name,
            'practices' => $team->practices()->pluck('name')->all(),
            'team_size' => $team->members->count() + 1,
            'answered' => $memberResponses->pluck('user_id')->unique()->count(),
            'overall' => round($memberResponses->avg('score') ?? 0, 1),
            'categories' => $categoryAverages($memberResponses)->all(),
            'previous_categories' => $previous ? $categoryAverages($previous->responses->where('respondent_type', 'member'))->all() : null,
            'external_categories' => ($ext = $assessment->responses->where('respondent_type', 'external'))->isNotEmpty() ? $categoryAverages($ext)->all() : null,
            'lowest' => $questions->take(4)->all(),
            'highest' => $questions->reverse()->take(2)->values()->all(),
        ];
    }

    private function prompt(array $s): string
    {
        $lines = fn (array $map) => collect($map)->map(fn ($v, $k) => "- {$k}: {$v}/4")->implode("\n");
        $change = '';
        if ($s['previous_categories']) {
            $change = "\nPrevious assessment by category:\n".$lines($s['previous_categories']);
        }
        $external = $s['external_categories'] ? "\nOutside evaluators' view by category:\n".$lines($s['external_categories']) : '';
        $question = fn ($q) => "- \"{$q['text']}\" ({$q['category']}): {$q['avg']}/4. Now: {$q['current_level']}"
            .($q['next_level'] ? " Next level: {$q['next_level']}" : '');
        $practices = implode(', ', $s['practices']);

        return <<<PROMPT
You are an experienced agile coach giving a team short, encouraging, practical feedback on their agile maturity self-assessment (0-4 scale: 0 not doing it, 4 exemplary).

Team: a {$s['framework']} team working in {$s['domain']}. Practices they follow: {$practices}.
{$s['answered']} of {$s['team_size']} team members answered. Overall average: {$s['overall']}/4.

Average by category:
{$lines($s['categories'])}{$change}{$external}

Lowest-scoring questions:
{$this->implodeQuestions($s['lowest'], $question)}

Highest-scoring questions:
{$this->implodeQuestions($s['highest'], $question)}

Write feedback for the whole team:
- a short summary of where they are and the most important theme (mention clear improvements or drops since last time, if any);
- 1-2 genuine strengths;
- 2-3 focus areas, most impactful first, each with why (from the scores), ONE small concrete next step they can try in the next sprint or two, and what the next level looks like (use the next-level guide);
- 2-3 open questions to discuss in their next retrospective.

Rules: be specific to these scores and to a {$s['framework']} team, and use that framework's own vocabulary (e.g. a Kanban team has no sprints: say "in the next week or two" or "on the board"); supportive, not judgemental; plain language; no generic advice; keep every item brief. If few members answered, gently note the results may not represent the whole team.
PROMPT;
    }

    private function implodeQuestions(array $questions, callable $format): string
    {
        return collect($questions)->map($format)->implode("\n") ?: '- (none)';
    }
}
