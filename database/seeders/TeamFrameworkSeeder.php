<?php

namespace Database\Seeders;

use App\Models\TeamFramework;
use Illuminate\Database\Seeder;

class TeamFrameworkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // Scrum and KanBan; the others are added by the
        // 2026_12_09_000003_insert_more_team_frameworks migration.
        foreach (['Scrum', 'KanBan'] as $type) {
            TeamFramework::firstOrCreate(['name' => $type]);
        }
    }
}
