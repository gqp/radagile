<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Radagile is framework-agnostic: teams pick whichever way of working they
 * use. Adds the common frameworks beyond Scrum and Kanban (reference data,
 * so it's a migration: seeders don't run in production). Existing rows,
 * including admin edits, are left alone; admins can add more under
 * Admin → Teams → Frameworks.
 */
return new class extends Migration
{
    private const FRAMEWORKS = [
        'Scrumban',
        'SAFe',
        'XP (Extreme Programming)',
        'LeSS',
        'Shape Up',
        'Hybrid / Other',
    ];

    public function up(): void
    {
        $now = now();

        DB::table('team_frameworks')->insertOrIgnore(array_map(
            fn ($name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now],
            self::FRAMEWORKS,
        ));

        Cache::forget('team_frameworks');
    }

    public function down(): void
    {
        // Only remove frameworks no team uses.
        DB::table('team_frameworks')
            ->whereIn('name', self::FRAMEWORKS)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('teams')->whereColumn('teams.team_framework_id', 'team_frameworks.id'))
            ->delete();

        Cache::forget('team_frameworks');
    }
};
