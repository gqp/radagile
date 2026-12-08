<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamMembersTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $admin;
    private User $owner;
    private User $member;
    private User $outsider;
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();

        $this->admin = User::role('Admin')->firstOrFail();
        $this->owner = $this->makeUser('Olive Owner');
        $this->member = $this->makeUser('Mia Member');
        $this->outsider = $this->makeUser('Otto Outsider');

        $this->team = Team::create([
            'name' => 'Members Team',
            'description' => 'Team for member tests',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
            'owner_id' => $this->owner->id,
        ]);
        $this->team->members()->attach($this->owner->id, ['role' => 'lead']);
        $this->team->members()->attach($this->member->id, ['role' => 'member']);
    }

    private function makeUser(string $name): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole('User');

        return $user;
    }

    private function roleOf(User $user): ?string
    {
        return $this->team->members()->where('users.id', $user->id)->first()?->pivot->role;
    }

    public function test_team_page_links_to_working_member_pages(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teams.show', $this->team))
            ->assertOk()
            ->assertSee(route('admin.teams.members.create', $this->team))
            ->assertSee(route('admin.teams.members.edit', [$this->team, $this->member->id]));

        $this->actingAs($this->admin)->get(route('admin.teams.members.create', $this->team))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.teams.members.edit', [$this->team, $this->member->id]))->assertOk();
    }

    public function test_add_page_offers_only_non_members(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teams.members.create', $this->team))
            ->assertOk()
            ->assertSee('Otto Outsider')
            ->assertDontSee('Mia Member')
            ->assertSee('Team Lead')
            ->assertSee('Observer');
    }

    public function test_admin_adds_a_member_with_a_role(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.teams.members.store', $this->team), ['user_id' => $this->outsider->id, 'role' => 'observer'])
            ->assertRedirect(route('admin.teams.show', $this->team))
            ->assertSessionHas('success');

        $this->assertSame('observer', $this->roleOf($this->outsider));
    }

    public function test_adding_an_existing_member_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.teams.members.create', $this->team))
            ->post(route('admin.teams.members.store', $this->team), ['user_id' => $this->member->id, 'role' => 'lead'])
            ->assertSessionHas('error');

        $this->assertSame('member', $this->roleOf($this->member));
        $this->assertSame(2, $this->team->members()->count());
    }

    public function test_roles_must_be_team_member_roles(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.teams.members.store', $this->team), ['user_id' => $this->outsider->id, 'role' => 'coach'])
            ->assertSessionHasErrors('role');

        $this->actingAs($this->admin)
            ->put(route('admin.teams.members.update', [$this->team, $this->member->id]), ['role' => 'admin'])
            ->assertSessionHasErrors('role');

        $this->assertNull($this->roleOf($this->outsider));
        $this->assertSame('member', $this->roleOf($this->member));
    }

    public function test_admin_changes_a_members_role(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.teams.members.update', [$this->team, $this->member->id]), ['role' => 'lead'])
            ->assertRedirect(route('admin.teams.show', $this->team))
            ->assertSessionHas('success', "Mia Member's role was changed to Team Lead.");

        $this->assertSame('lead', $this->roleOf($this->member));
    }

    public function test_admin_removes_a_member_but_not_the_owner(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('admin.teams.members.destroy', [$this->team, $this->member->id]))
            ->assertRedirect(route('admin.teams.show', $this->team));
        $this->assertNull($this->roleOf($this->member));

        $this->actingAs($this->admin)
            ->delete(route('admin.teams.members.destroy', [$this->team, $this->owner->id]))
            ->assertSessionHas('error');
        $this->assertSame('lead', $this->roleOf($this->owner));
    }

    public function test_non_members_and_bad_ids_are_not_found(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teams.members.edit', [$this->team, $this->outsider->id]))->assertNotFound();
        $this->actingAs($this->admin)->get("/admin/teams/{$this->team->id}/members/abc/edit")->assertNotFound();
    }

    public function test_members_index_redirects_to_the_team_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.teams.members.index', $this->team))
            ->assertRedirect(route('admin.teams.show', $this->team));
    }

    public function test_regular_users_cannot_manage_members(): void
    {
        $this->actingAs($this->owner)->get(route('admin.teams.members.create', $this->team))->assertForbidden();
        $this->actingAs($this->owner)
            ->post(route('admin.teams.members.store', $this->team), ['user_id' => $this->outsider->id, 'role' => 'member'])
            ->assertForbidden();
    }
}
