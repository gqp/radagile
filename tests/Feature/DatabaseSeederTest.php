<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Team;
use App\Models\TeamMemberRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_seeds_only_the_admin_and_reference_data(): void
    {
        $this->assertSame(1, User::count());
        $this->assertSame(0, Team::count());
        $this->assertSame(0, Assessment::count());
        // Only the starter library (5 per practice, 8 practices) from the
        // 2026_12_09_000006/7 migrations; demo questions come from DemoDataSeeder.
        $this->assertSame(40, Question::count());

        $this->assertGreaterThan(0, Plan::count());
        $this->assertGreaterThan(0, TeamMemberRole::count());
        $this->assertGreaterThan(0, QuestionCategory::count());
    }

    public function test_seeded_admin_can_open_admin_pages(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->can('access-admin-panel'));

        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }
}
