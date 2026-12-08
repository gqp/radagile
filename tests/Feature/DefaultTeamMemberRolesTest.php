<?php

namespace Tests\Feature;

use App\Models\TeamMemberRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultTeamMemberRolesTest extends TestCase
{
    use RefreshDatabase; // migrations only, no seeders, like production

    private function runMigration(): void
    {
        (require database_path('migrations/2026_12_08_000001_insert_default_team_member_roles.php'))->up();
    }

    public function test_migrations_alone_create_the_default_roles(): void
    {
        $this->assertSame(['lead', 'member', 'observer'], TeamMemberRole::allOrdered()->pluck('slug')->all());
        $this->assertSame('member', TeamMemberRole::where('is_default', true)->sole()->slug);
        $this->assertTrue(TeamMemberRole::where('slug', 'member')->sole()->hasPermission('take-assessments'));
    }

    public function test_rerunning_keeps_admin_edits_and_a_single_default(): void
    {
        TeamMemberRole::where('slug', 'member')->update(['is_default' => false]);
        TeamMemberRole::where('slug', 'lead')->update(['name' => 'Captain', 'is_default' => true]);

        $this->runMigration();

        $this->assertSame(3, TeamMemberRole::count());
        $this->assertSame('Captain', TeamMemberRole::where('slug', 'lead')->sole()->name);
        $this->assertSame('lead', TeamMemberRole::where('is_default', true)->sole()->slug);
    }

    public function test_fills_in_missing_roles_on_an_empty_table(): void
    {
        TeamMemberRole::query()->delete();

        $this->runMigration();

        $this->assertSame(3, TeamMemberRole::count());
        $this->assertSame('member', TeamMemberRole::where('is_default', true)->sole()->slug);
    }
}
