<?php

namespace App\Services\Ai;

use App\Models\AiExplanation;
use App\Models\AiUsage;
use App\Models\Question;
use App\Models\Team;
use App\Models\User;

/**
 * "Explain this question for my team": what a question asks, what it looks
 * like for the team's framework and domain, an example per score, and
 * questions to reflect on. It never suggests a score.
 *
 * Explanations are shared per question + framework + domain (ai_explanations),
 * so only the first similar team triggers an AI call; everyone after gets it
 * instantly, free, without using their monthly AI uses. An explanation older
 * than the question's last edit is regenerated.
 */
class QuestionExplainer
{
    public function __construct(private Ai $ai) {}

    /** Whether to show the "Explain" link to this user. */
    public static function offered(User $user): bool
    {
        return Ai::enabled('explain') && Ai::planAllows($user, 'explain');
    }

    /**
     * @return array{explanation: array, shared: bool}
     *
     * @throws AiUnavailableException
     */
    public function explain(User $user, Question $question, Team $team): array
    {
        if (! self::offered($user)) {
            throw new AiUnavailableException("Question explanations aren't available on your plan right now.");
        }

        $team->loadMissing(['framework', 'domain']);
        $question->loadMissing('category');

        $saved = AiExplanation::where('question_id', $question->id)
            ->where('team_framework_id', $team->team_framework_id)
            ->where('team_domain_id', $team->team_domain_id)
            ->where('created_at', '>=', $question->updated_at ?? now()->subCentury())
            ->latest('id')
            ->first();

        if ($saved) {
            AiUsage::create([
                'user_id' => $user->id, 'team_id' => $team->id, 'feature' => 'explain',
                'model' => $saved->model, 'status' => 'shared', 'cost_usd' => 0,
            ]);

            return ['explanation' => self::tidy($saved->content), 'shared' => true];
        }

        $result = $this->ai->generate($user, 'explain', $this->prompt($question, $team), [
            'teamId' => $team->id,
            'maxTokens' => 3000,
            'timeout' => 30.0,
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'plain_meaning' => ['type' => 'string', 'description' => 'What the question is really asking, in 1-2 plain sentences.'],
                    'for_your_team' => ['type' => 'string', 'description' => 'What this looks like for this kind of team, 2-3 sentences.'],
                    'levels' => [
                        'type' => 'array',
                        'description' => 'Exactly 5 entries, in order for scores 0 to 4: a concrete, recognisable example in this team\'s context. Do not start an entry with its number.',
                        'items' => ['type' => 'string'],
                    ],
                    'ask_yourself' => [
                        'type' => 'array',
                        'description' => '2-3 short reflective questions that help the person decide which level fits.',
                        'items' => ['type' => 'string'],
                    ],
                ],
                'required' => ['plain_meaning', 'for_your_team', 'levels', 'ask_yourself'],
                'additionalProperties' => false,
            ],
        ]);

        $content = self::tidy($result['data']);

        AiExplanation::create([
            'question_id' => $question->id,
            'team_framework_id' => $team->team_framework_id,
            'team_domain_id' => $team->team_domain_id,
            'content' => $content,
            'model' => (string) config('services.anthropic.model'),
        ]);

        return ['explanation' => $content, 'shared' => false];
    }

    /** Five levels max, without a leading "0:" / "1." the page already shows. */
    private static function tidy(array $content): array
    {
        $content['levels'] = array_map(
            fn ($text) => preg_replace('/^\s*\d\s*[:.)\-–]\s*/u', '', (string) $text),
            array_slice(array_values($content['levels'] ?? []), 0, 5),
        );

        return $content;
    }

    private function prompt(Question $question, Team $team): string
    {
        $framework = $team->framework?->name ?? 'an agile';
        $domain = $team->domain?->name ?? 'general';
        $levels = collect(range(0, 4))
            ->map(fn ($i) => "{$i} = ".($question->{"tip_{$i}"} ?: '(no description)'))
            ->implode("\n");

        return <<<PROMPT
A team member is answering an agile maturity self-assessment about their own team and isn't sure what this question means for their team. Help them understand it so they can answer honestly.

Team context: a {$framework} team working in {$domain}.
Category: {$question->category?->name}
Question: {$question->text}
Scoring guide (0-4):
{$levels}

Explain in plain, friendly language a non-expert understands:
- what the question is really asking;
- what it looks like day to day for a {$framework} team in {$domain} (translate framework-specific terms, e.g. if the question says "sprint" but the team uses Kanban, say what the equivalent is);
- one concrete, recognisable example of each score 0-4 for this kind of team, consistent with the scoring guide;
- 2-3 short questions they can ask themselves to decide.

Rules: never recommend or hint at which score their team should pick, and don't judge any level as bad. Keep each part short. No jargon without a quick explanation.
PROMPT;
    }
}
