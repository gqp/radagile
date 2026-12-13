<?php

namespace Tests\Feature;

use App\Jobs\RunDemoDataSeeder;
use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::role('Admin')->firstOrFail();
    }

    public function test_settings_page_says_there_is_no_demo_data(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('No demo data');
    }

    public function test_settings_page_shows_demo_data_counts(): void
    {
        $this->seed(DemoDataSeeder::class);
        $status = DemoDataSeeder::status();

        $this->assertGreaterThan(0, $status['users']);
        $this->assertGreaterThan(0, $status['teams']);
        $this->assertGreaterThan(0, $status['assessments']);

        $this->actingAs($this->admin())
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Demo data present')
            ->assertSee("{$status['users']} users, {$status['teams']} teams, {$status['assessments']} assessments");
    }

    public function test_settings_page_shows_a_queued_generate_job(): void
    {
        config(['queue.default' => 'database']);

        $this->actingAs($this->admin())
            ->post(route('admin.demo-data.run'))
            ->assertRedirect();

        $this->actingAs($this->admin())
            ->get(route('admin.settings'))
            ->assertSee('Generating demo data');
    }

    public function test_generate_button_queues_the_job(): void
    {
        Queue::fake();

        $this->actingAs($this->admin())->post(route('admin.demo-data.run'));

        Queue::assertPushed(RunDemoDataSeeder::class);
    }

    public function test_demo_users_cannot_open_admin_pages(): void
    {
        $this->seed(DemoDataSeeder::class);
        $demoUser = User::where('email', 'like', 'demo.%@example.com')->firstOrFail();

        $this->actingAs($demoUser)->get(route('dashboard'))->assertOk();
        $this->actingAs($demoUser)->get(route('admin.settings'))->assertForbidden();
    }

    public function test_remove_deletes_all_demo_data_and_keeps_the_admin(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->actingAs($this->admin())
            ->delete(route('admin.demo-data.remove'))
            ->assertRedirect();

        $this->assertSame(['users' => 0, 'teams' => 0, 'assessments' => 0, 'invites' => 0, 'organizations' => 0], DemoDataSeeder::status());
        $this->assertSame(1, User::count());
    }

    public function test_demo_organizations_include_people_in_more_than_one(): void
    {
        $this->seed(DemoDataSeeder::class);

        $orgs = Organization::with('teams')->orderBy('name')->get();
        $this->assertSame(['Bluebird Demo Labs', 'Northwind Demo Co'], $orgs->pluck('name')->all());

        // Every team's owner is in its organization; one demo team is in none.
        foreach ($orgs as $org) {
            $this->assertNotEmpty($org->teams);
            foreach ($org->teams as $team) {
                $this->assertTrue($org->hasMember($team->owner), "{$team->name}'s owner is in {$org->name}");
            }
        }
        $this->assertSame(1, Team::whereNull('organization_id')->count());

        // People in both, with each mix of roles.
        $roles = User::where('email', 'like', 'demo.%')->get()
            ->map(fn ($u) => $orgs->map(fn ($o) => $o->roleOf($u))->filter()->sort()->values()->implode('+'))
            ->filter(fn ($r) => str_contains($r, '+'));
        foreach (['admin+owner', 'member+owner', 'admin+admin', 'member+member'] as $mix) {
            $this->assertContains($mix, $roles->all(), "someone is {$mix}");
        }

        // A person in both sees both on their Organizations page.
        $both = User::where('email', 'like', 'demo.%')->get()->first(fn ($u) => $orgs->every(fn ($o) => $o->hasMember($u)));
        $this->actingAs($both)->get(route('user.organizations.index'))->assertOk()
            ->assertSee('Northwind Demo Co')->assertSee('Bluebird Demo Labs');

        // Owners are on a plan that allows the organizations they own.
        foreach ($orgs as $org) {
            $owner = $org->owner->fresh();
            $this->assertGreaterThanOrEqual($owner->organizationsOwned()->count(), $owner->organizationLimit() ?? PHP_INT_MAX, "{$owner->name}'s plan allows their organization");
        }

        // Running it again doesn't duplicate anything.
        $this->seed(DemoDataSeeder::class);
        $this->assertSame(2, Organization::count());
    }
}
