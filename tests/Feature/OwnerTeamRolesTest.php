<?php

namespace Tests\Feature;

use App\Mail\TeamRegistrationInvite;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Team owners pick roles from team_member_roles (lead, member, observer);
 * the server must accept those, not the old admin/coach/member list.
 */
class OwnerTeamRolesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $owner;
    private User $member;
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();

        $this->owner = $this->makeUser('Olive Owner');
        $this->member = $this->makeUser('Mia Member');

        $this->team = Team::create([
            'name' => 'Owner Team',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
            'owner_id' => $this->owner->id,
        ]);
        $this->team->members()->attach($this->owner->id, ['role' => 'lead']);
        $this->team->members()->attach($this->member->id, ['role' => 'member']);
    }

    private function makeUser(string $name): User
    {
        $user = User::factory()->create(['name' => $name, 'is_active' => true]);
        $user->assignRole('User');

        return $user;
    }

    private function roleOf(User $user): ?string
    {
        return $this->team->members()->where('users.id', $user->id)->first()?->pivot->role;
    }

    public function test_owner_can_set_every_team_role(): void
    {
        foreach (['lead' => 'Team Lead', 'observer' => 'Observer', 'member' => 'Team Member'] as $slug => $name) {
            $this->actingAs($this->owner)
                ->patch(route('user.teams.members.update-role', [$this->team, $this->member]), ['role' => $slug])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success', "Mia Member's role updated to {$name}.");

            $this->assertSame($slug, $this->roleOf($this->member));
        }
    }

    public function test_old_role_names_are_rejected(): void
    {
        foreach (['admin', 'coach'] as $old) {
            $this->actingAs($this->owner)
                ->patch(route('user.teams.members.update-role', [$this->team, $this->member]), ['role' => $old])
                ->assertSessionHasErrors('role');
        }

        $this->assertSame('member', $this->roleOf($this->member));
    }

    public function test_cannot_set_the_role_of_someone_outside_the_team(): void
    {
        $outsider = $this->makeUser('Otto Outsider');

        $this->actingAs($this->owner)
            ->patch(route('user.teams.members.update-role', [$this->team, $outsider]), ['role' => 'lead'])
            ->assertNotFound();
    }

    public function test_only_the_owner_can_change_roles(): void
    {
        $this->actingAs($this->member)
            ->patch(route('user.teams.members.update-role', [$this->team, $this->member]), ['role' => 'lead'])
            ->assertForbidden();
    }

    public function test_owner_invites_by_email_with_a_team_role(): void
    {
        Mail::fake();
        $plan = Plan::create([
            'name' => 'Teams Plan', 'description' => 'Test plan', 'price' => 0, 'interval' => 'monthly',
            'is_active' => true, 'max_members' => 10,
        ]);
        Subscription::create(['user_id' => $this->owner->id, 'plan_id' => $plan->id, 'starts_at' => now(), 'is_active' => true]);

        $this->actingAs($this->owner)
            ->post(route('user.teams.members.invite', $this->team), [
                'email' => 'new.person@example.com', 'role' => 'observer', 'expires_in' => 7,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('team_invitations', [
            'team_id' => $this->team->id, 'email' => 'new.person@example.com', 'role' => 'observer',
        ]);
        Mail::assertQueued(TeamRegistrationInvite::class, fn ($mail) => $mail->role === 'Observer');
    }

    public function test_invites_reject_old_role_names(): void
    {
        $this->actingAs($this->owner)
            ->post(route('user.teams.members.invite', $this->team), [
                'email' => 'new.person@example.com', 'role' => 'coach', 'expires_in' => 7,
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_owner_on_a_plan_without_features_can_invite_by_email(): void
    {
        Mail::fake();
        $plan = Plan::create([
            'name' => 'Bare Plan', 'description' => 'No features', 'price' => 0, 'interval' => 'free',
            'is_active' => true, 'max_members' => 10, 'features' => null,
        ]);
        Subscription::create(['user_id' => $this->owner->id, 'plan_id' => $plan->id, 'starts_at' => now(), 'is_active' => true]);

        $this->actingAs($this->owner)
            ->get(route('user.teams.show', $this->team))
            ->assertOk()
            ->assertSee('Send Registration Invite')
            ->assertDontSee('requires a higher plan');

        $this->actingAs($this->owner)
            ->post(route('user.teams.members.invite', $this->team), [
                'email' => 'someone.new@example.com', 'role' => 'member', 'expires_in' => 7,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('team_invitations', ['team_id' => $this->team->id, 'email' => 'someone.new@example.com']);
    }
}
