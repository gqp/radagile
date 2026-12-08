<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the admin account and the reference data the app needs.
     *
     * No sample users, teams, assessments or questions: those come only from
     * DemoDataSeeder (Admin → Settings → Generate Demo Data, or
     * `php artisan db:seed --class=DemoDataSeeder`), so they can all be
     * removed again in one click.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class, // roles + permissions; must run before users get roles
            UserSeeder::class,       // the admin account only
            SettingsSeeder::class,
            PlanSeeder::class,
            SubscriptionSeeder::class, // free plan for the admin
            TeamDomainSeeder::class,
            TeamFrameworkSeeder::class,
            TeamMemberRoleSeeder::class,
            QuestionCategorySeeder::class, // DemoDataSeeder adds its questions to these
        ]);
    }
}
