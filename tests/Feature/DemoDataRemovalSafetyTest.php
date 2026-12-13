<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Invite;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Remove Demo Data" must delete only what DemoDataSeeder created, even when
 * real data looks similar (same team name, invite code starting with "demo").
 */
class DemoDataRemovalSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $admin;

    private User $real;

    private Team $realLookalike;

    private Team $realTeam;

    private Assessment $realAssessment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();

        $this->admin = User::role('Admin')->firstOrFail();
        $this->seed(DemoDataSeeder::class);

        $this->real = User::factory()->create(['name' => 'Rita Real', 'email' => 'rita@realcompany.test', 'is_active' => true]);
        $this->real->assignRole('User');

        $teamFields = [
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
            'owner_id' => $this->real->id,
        ];
        // Same name as a demo team, but owned by a real user.
        $this->realLookalike = Team::create(['name' => 'Growth Squad'] + $teamFields);
        $this->realTeam = Team::create(['name' => 'Real Team'] + $teamFields);
        $this->realTeam->members()->attach($this->real->id, ['role' => 'lead']);

        // A demo user on a real team, and a real user on a demo team.
        $demoUser = User::where('email', 'like', 'demo.%@example.com')->firstOrFail();
        $this->realTeam->members()->attach($demoUser->id, ['role' => 'member']);
        $demoTeam = Team::where('name', 'Platform Engineering')->firstOrFail();
        $demoTeam->members()->attach($this->real->id, ['role' => 'member']);

        $this->realAssessment = Assessment::create(['team_id' => $this->realTeam->id, 'created_by' => $this->real->id, 'title' => 'Real assessment']);

        // Real invite codes are 10 random mixed-case characters; some can
        // start with "demo" in any case. (Codes are unique case-insensitively.)
        foreach (['demoK3xQ9z', 'DEMOab12cd', 'xY7pQ2mN8r'] as $code) {
            Invite::create(['code' => $code, 'created_by' => $this->admin->id, 'max_uses' => 1, 'times_used' => 0, 'is_active' => true, 'expires_at' => now()->addDays(7)]);
        }
    }

    public function test_status_counts_only_demo_data(): void
    {
        $this->assertSame(['users' => 20, 'teams' => 6, 'assessments' => 66, 'invites' => 5, 'organizations' => 1], DemoDataSeeder::status());
    }

    public function test_remove_keeps_all_real_data(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.demo-data.remove'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(['users' => 0, 'teams' => 0, 'assessments' => 0, 'invites' => 0, 'organizations' => 0], DemoDataSeeder::status());

        // Real people, teams, assessments and invites are untouched.
        $this->assertModelExists($this->admin);
        $this->assertModelExists($this->real);
        $this->assertModelExists($this->realLookalike);
        $this->assertModelExists($this->realTeam);
        $this->assertModelExists($this->realAssessment);
        $this->assertSame(
            ['DEMOab12cd', 'demoK3xQ9z', 'xY7pQ2mN8r'],
            Invite::orderByRaw('BINARY code')->pluck('code')->all()
        );

        // Only demo-related memberships are gone.
        $this->assertSame([$this->real->id], $this->realTeam->members()->pluck('users.id')->all());
        $this->assertSame([], $this->real->fresh()->teamsMemberOf()->where('teams.name', 'Platform Engineering')->pluck('teams.id')->all());
        $this->assertSame(0, User::where('email', 'like', 'demo.%@example.com')->count());
        $this->assertSame(['Growth Squad', 'Real Team'], Team::orderBy('name')->pluck('name')->all());
    }

    public function test_refuses_when_a_demo_user_owns_a_real_team(): void
    {
        // e.g. an admin made a demo user the owner of a real team. Deleting
        // demo users would cascade-delete that team, so nothing is removed.
        $demoUser = User::where('email', 'like', 'demo.%@example.com')->firstOrFail();
        $this->realTeam->update(['owner_id' => $demoUser->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.demo-data.remove'))
            ->assertRedirect()
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Real Team'));

        $this->assertSame(20, DemoDataSeeder::status()['users']);
        $this->assertModelExists($this->realTeam);
        $this->assertModelExists($demoUser);

        // The admin sees why on the settings page.
        $this->actingAs($this->admin)
            ->from(route('admin.settings'))
            ->followingRedirects()
            ->delete(route('admin.demo-data.remove'))
            ->assertOk()
            ->assertSeeText('Demo data was not removed')
            ->assertSeeText('Real Team');
    }

    public function test_settings_page_confirms_a_successful_removal(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.settings'))
            ->followingRedirects()
            ->delete(route('admin.demo-data.remove'))
            ->assertOk()
            ->assertSeeText('Removed demo data: 20 users, 6 teams, 5 invite codes')
            ->assertSeeText('No demo data');
    }
}
