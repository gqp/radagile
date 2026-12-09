<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        // insertOrIgnore: settings.name is unique, and migrations may already
        // have added some of these rows (e.g. homepage_live).
        DB::table('settings')->insertOrIgnore([
            ['name' => 'invite_only', 'value' => true],
            ['name' => 'notify_me', 'value' => true],
            ['name' => 'homepage_live', 'value' => false], // Off: "/" shows Coming Soon
        ]);
    }
}
