<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Default framework tags for the original practices (question categories).
 * Used by the 2026_12_09_000004 migration (production) and
 * QuestionCategorySeeder (fresh local/test databases). Admins edit tags
 * afterwards under Admin → Assessment Library → Categories.
 */
class PracticeDefaults
{
    private const ITERATIVE = ['Scrum', 'Scrumban', 'SAFe', 'XP (Extreme Programming)', 'LeSS', 'Hybrid / Other'];

    /**
     * Category name => framework names it's a default for. Categories not
     * listed stay untagged, which means every framework: Team Collaboration,
     * Code Quality & Technical Debt, Cross-Team Dependencies, Incident Response.
     *
     * @return array<string, array<int, string>>
     */
    public static function map(): array
    {
        return [
            // Kanban holds a daily standup and replenishes its backlog, but has
            // no sprints or prescribed retros. Shape Up has none of these.
            'Daily Standup' => [...self::ITERATIVE, 'KanBan'],
            'Backlog Grooming' => [...self::ITERATIVE, 'KanBan'],
            'Sprint Planning' => self::ITERATIVE,
            'Retrospectives' => self::ITERATIVE,
        ];
    }

    /**
     * Add the default tags (by name; missing categories/frameworks are
     * skipped). Only touches categories that have no tags yet, so admin
     * edits are never overwritten.
     */
    public static function apply(): void
    {
        $categories = DB::table('question_categories')->pluck('id', 'name');
        $frameworks = DB::table('team_frameworks')->pluck('id', 'name');
        $alreadyTagged = DB::table('question_category_team_framework')->distinct()->pluck('question_category_id')->all();

        $rows = [];
        foreach (self::map() as $category => $frameworkNames) {
            $categoryId = $categories[$category] ?? null;
            if (! $categoryId || in_array($categoryId, $alreadyTagged)) {
                continue;
            }
            foreach ($frameworkNames as $framework) {
                if (isset($frameworks[$framework])) {
                    $rows[] = ['question_category_id' => $categoryId, 'team_framework_id' => $frameworks[$framework]];
                }
            }
        }

        DB::table('question_category_team_framework')->insertOrIgnore($rows);
        Cache::forget('question_categories');
    }
}
