<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Team visibility (public/private) is stored in teams.type and shown on the
 * team pages and the admin list.
 */
class TeamVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $admin;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();

        $this->admin = User::role('Admin')->firstOrFail();

        $this->owner = User::factory()->create(['name' => 'Olive Owner', 'is_active' => true]);
        $this->owner->assignRole('User');
        $plan = Plan::create([
            'name' => 'Teams Plan', 'description' => 'Test plan', 'price' => 0, 'interval' => 'monthly',
            'is_active' => true, 'max_teams' => 5, 'max_members' => 10,
        ]);
        Subscription::create(['user_id' => $this->owner->id, 'plan_id' => $plan->id, 'starts_at' => now(), 'is_active' => true]);
    }

    private function fields(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Visible Team',
            'description' => 'Visibility test',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
        ], $overrides);
    }

    private function team(string $type = 'private'): Team
    {
        return Team::create($this->fields(['type' => $type, 'owner_id' => $this->owner->id]));
    }

    public function test_teams_are_private_unless_chosen_otherwise(): void
    {
        $team = Team::create($this->fields(['owner_id' => $this->owner->id]));

        $this->assertSame('private', $team->fresh()->type);
        $this->assertTrue($team->fresh()->isPrivate());
    }

    public function test_admin_creates_a_public_team(): void
    {
        $fields = $this->fields(['type' => 'public', 'owner_id' => $this->owner->id]);
        $fields['team_framework'] = $fields['team_framework_id'];
        unset($fields['team_framework_id']);

        $this->actingAs($this->admin)->post(route('admin.teams.store'), $fields)->assertSessionHasNoErrors();

        $this->assertSame('public', Team::where('name', 'Visible Team')->sole()->type);
    }

    public function test_admin_edit_shows_and_changes_visibility(): void
    {
        $team = $this->team('private');

        $this->actingAs($this->admin)->get(route('admin.teams.edit', $team))
            ->assertOk()
            ->assertSee('name="type"', false);

        $this->actingAs($this->admin)
            ->put(route('admin.teams.update', $team), $this->fields(['type' => 'public', 'owner_id' => $this->owner->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame('public', $team->fresh()->type);
    }

    public function test_owner_creates_and_edits_visibility(): void
    {
        $this->actingAs($this->owner)
            ->post(route('user.teams.store'), $this->fields(['type' => 'public']))
            ->assertSessionHasNoErrors();

        $team = Team::where('name', 'Visible Team')->sole();
        $this->assertSame('public', $team->type);

        $this->actingAs($this->owner)
            ->put(route('user.teams.update', $team), $this->fields(['type' => 'private']))
            ->assertSessionHasNoErrors();

        $this->assertSame('private', $team->fresh()->type);
    }

    public function test_unknown_visibility_is_rejected(): void
    {
        $team = $this->team('private');

        $this->actingAs($this->owner)
            ->put(route('user.teams.update', $team), $this->fields(['type' => 'secret']))
            ->assertSessionHasErrors('type');

        $this->assertSame('private', $team->fresh()->type);
    }

    public function test_visibility_is_shown_on_team_pages_and_admin_list(): void
    {
        $team = $this->team('public');
        $team->members()->attach($this->owner->id, ['role' => 'lead']);

        $this->actingAs($this->admin)->get(route('admin.teams.index'))->assertOk()->assertSee('Visibility')->assertSee('Public');
        $this->actingAs($this->admin)->get(route('admin.teams.show', $team))->assertOk()->assertSee('Public team');
        $this->actingAs($this->owner)->get(route('user.teams.show', $team))->assertOk()->assertSee('Public team');
    }
}
