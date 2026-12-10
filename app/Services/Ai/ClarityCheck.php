<?php

namespace App\Services\Ai;

use App\Models\TeamFramework;
use App\Models\User;

/**
 * Admin-only "clarity check" for the question library: flags wording that
 * makes a question hard to answer (vague, two questions in one, tied to one
 * framework, leading, jargon, a scoring guide that doesn't climb evenly) and
 * suggests a clearer question and guide. Works on the form's current,
 * unsaved contents; nothing is saved until the admin saves the form.
 */
class ClarityCheck
{
    public const ISSUE_TYPES = [
        'vague' => 'Vague',
        'double_barrelled' => 'Two questions in one',
        'framework_specific' => 'Framework-specific',
        'leading' => 'Leading',
        'jargon' => 'Jargon',
        'scale' => 'Scoring guide',
        'other' => 'Other',
    ];

    public function __construct(private Ai $ai) {}

    public static function offered(User $user): bool
    {
        return $user->hasPermissionTo('access-admin-panel') && Ai::enabled('clarity');
    }

    /**
     * @param  array{text: string, category?: string|null, tips: array<int, string|null>}  $question
     * @return array{verdict: string, issues: array, suggested_text: string, suggested_tips: array, note: string}
     *
     * @throws AiUnavailableException
     */
    public function check(User $user, array $question): array
    {
        if (! self::offered($user)) {
            throw new AiUnavailableException('The clarity check is turned off.');
        }

        $result = $this->ai->generate($user, 'clarity', $this->prompt($question), [
            'maxTokens' => 3000,
            'timeout' => 30.0,
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'verdict' => ['type' => 'string', 'enum' => ['clear', 'could_be_clearer', 'unclear']],
                    'issues' => [
                        'type' => 'array',
                        'description' => 'Problems that would make people unsure how to answer. Empty if the question is clear.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'type' => ['type' => 'string', 'enum' => array_keys(self::ISSUE_TYPES)],
                                'detail' => ['type' => 'string', 'description' => 'One sentence: what the problem is and why it confuses people.'],
                            ],
                            'required' => ['type', 'detail'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'suggested_text' => ['type' => 'string', 'description' => 'A clearer version of the question (the original if it is already clear).'],
                    'suggested_tips' => [
                        'type' => 'array',
                        'description' => 'Exactly 5 scoring guide entries, for scores 0 to 4, matching the suggested question. Do not start an entry with its number.',
                        'items' => ['type' => 'string'],
                    ],
                    'note' => ['type' => 'string', 'description' => 'One short sentence summarising what changed and why, or that no change is needed.'],
                ],
                'required' => ['verdict', 'issues', 'suggested_text', 'suggested_tips', 'note'],
                'additionalProperties' => false,
            ],
        ]);

        $data = $result['data'];
        $tips = array_slice(array_values($data['suggested_tips'] ?? []), 0, 5);
        $data['suggested_tips'] = array_map(fn ($t) => preg_replace('/^\s*\d\s*[:.)\-–]\s*/u', '', (string) $t), $tips);
        $data['issues'] = array_map(fn ($i) => [...$i, 'label' => self::ISSUE_TYPES[$i['type']] ?? 'Other'], $data['issues'] ?? []);

        return $data;
    }

    private function prompt(array $q): string
    {
        $frameworks = TeamFramework::orderBy('name')->pluck('name')->implode(', ');
        $tips = collect(range(0, 4))->map(fn ($i) => "{$i} = ".(trim((string) ($q['tips'][$i] ?? '')) ?: '(empty)'))->implode("\n");
        $category = $q['category'] ?: '(none)';

        return <<<PROMPT
You review questions for an agile team maturity self-assessment. Team members answer each question about their own team on a 0-4 scale using the scoring guide. Teams use different frameworks ({$frameworks}), so questions should make sense for any team that follows the practice unless the practice itself is framework-specific.

Category (practice): {$category}
Question: {$q['text']}
Scoring guide:
{$tips}

Check whether a typical team member would know exactly how to answer. Flag only real problems:
- vague: unclear what is being measured, or words like "good"/"well" with no observable meaning;
- double_barrelled: asks about two things that could score differently;
- framework_specific: uses terms only one framework has (e.g. "sprint", "Scrum Master") when the practice applies more widely;
- leading: implies the right answer;
- jargon: terms a non-expert might not know;
- scale: the guide's levels don't climb evenly, overlap, are missing, or don't match the question;
- other.

Then suggest a clearer question (short, one observable behaviour, neutral, framework-neutral where possible) and a matching 5-level guide where each level is concrete and observable, 0 = not happening and 4 = exemplary and sustained. If the question is already clear, say so, keep it, and only tidy the guide if needed.
PROMPT;
    }
}
