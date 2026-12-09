<?php

use App\Support\PracticeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Adds the standard practices (question categories) that production never
 * had (and makes sure Scrum and KanBan exist), then applies their default framework tags (App\Support\PracticeDefaults).
 * Categories that already exist (matched by name) are left as they are.
 */
return new class extends Migration
{
    private const PRACTICES = [
        'Daily Standup' => 'How the team syncs each day: focus, blockers and keeping work moving.',
        'Sprint Planning' => 'Planning a sprint or iteration: goals, sizing and commitment.',
        'Retrospectives' => 'Regularly reflecting on how the team works and following through on improvements.',
        'Backlog Grooming' => 'Keeping upcoming work refined, prioritised and ready to start.',
        'Team Collaboration' => 'Communication, trust and shared ownership within the team.',
    ];

    public function up(): void
    {
        $existing = DB::table('question_categories')->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $now = now();

        foreach (self::PRACTICES as $name => $description) {
            if (! in_array(mb_strtolower($name), $existing, true)) {
                DB::table('question_categories')->insert([
                    'name' => $name,
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Tags need the frameworks to exist. Production already has Scrum and
        // KanBan; on a fresh database they'd otherwise only come from the
        // seeder, after this runs.
        foreach (['Scrum', 'KanBan'] as $framework) {
            if (! DB::table('team_frameworks')->where('name', $framework)->exists()) {
                DB::table('team_frameworks')->insert(['name' => $framework, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        Cache::forget('team_frameworks');

        PracticeDefaults::apply();
        Cache::forget('question_categories');
    }

    public function down(): void
    {
        // Only remove the ones this migration could have added and nothing uses.
        DB::table('question_categories')
            ->whereIn('name', array_keys(self::PRACTICES))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('questions')->whereColumn('questions.category_id', 'question_categories.id'))
            ->delete();
        Cache::forget('question_categories');
    }
};
