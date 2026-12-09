<?php

namespace Tests\Feature;

use App\Mail\InviteNotification;
use App\Mail\TeamInviteNotification;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Links in invitation emails are clicked in a mail client, i.e. GET
 * requests. They must land somewhere useful, never on an error page.
 */
class InvitationLinksTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $owner;
    private User $invitee;
    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();

        $this->owner = $this->makeUser('Olive Owner');
        $this->invitee = $this->makeUser('Ivy Invitee');

        $plan = Plan::create([
            'name' => 'Teams Plan', 'description' => 'Test plan', 'price' => 0, 'interval' => 'monthly',
            'is_active' => true, 'max_teams' => 5, 'max_members' => 10, 'features' => ['team-invitations'],
        ]);
        Subscription::create(['user_id' => $this->owner->id, 'plan_id' => $plan->id, 'starts_at' => now(), 'is_active' => true]);

        $this->team = Team::create([
            'name' => 'Invite Team',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
            'owner_id' => $this->owner->id,
        ]);
        $this->team->members()->attach($this->owner->id, ['role' => 'lead']);
    }

    private function makeUser(string $name): User
    {
        $user = User::factory()->create(['name' => $name, 'is_active' => true]);
        $user->assignRole('User');

        return $user;
    }

    private function invite(array $overrides = []): TeamInvitation
    {
        return $this->team->invitations()->create(array_merge([
            'email' => $this->invitee->email,
            'role' => 'observer',
            'code' => str_repeat('a', 32),
            'created_by' => $this->owner->id,
            'expires_at' => now()->addDays(7),
        ], $overrides));
    }

    public function test_owner_invite_email_link_opens_and_can_be_accepted(): void
    {
        Mail::fake();

        $this->actingAs($this->owner)
            ->post(route('user.teams.members.add', $this->team), ['user_id' => $this->invitee->id, 'role' => 'observer'])
            ->assertSessionHas('success');

        $invitation = TeamInvitation::where('email', $this->invitee->email)->sole();
        $link = route('user.teams.invite.show', $invitation->code);
        Mail::assertQueued(TeamInviteNotification::class, fn ($mail) => $mail->acceptUrl === $link);

        // Clicking the email link (GET) lands on My Teams with a note.
        $this->actingAs($this->invitee)->get($link)
            ->assertRedirect(route('user.teams.index'))
            ->assertSessionHas('info', "You've been invited to join Invite Team. Accept or decline the invitation below.");

        $this->actingAs($this->invitee)->get(route('user.teams.index'))
            ->assertOk()
            ->assertSee(route('user.teams.invite.accept', $invitation->code));

        // Accepting there (POST) adds them with the invited role.
        $this->actingAs($this->invitee)->post(route('user.teams.invite.accept', $invitation->code))
            ->assertRedirect(route('user.teams.show', $this->team));
        $this->assertSame('observer', $this->team->members()->where('users.id', $this->invitee->id)->first()->pivot->role);
    }

    public function test_logged_out_visitors_are_asked_to_log_in(): void
    {
        $this->get(route('user.teams.invite.show', $this->invite()->code))->assertRedirect(route('login'));
    }

    public function test_expired_unknown_and_wrong_address_links_explain_themselves(): void
    {
        $expired = $this->invite(['code' => str_repeat('e', 32), 'expires_at' => now()->subDay()]);
        $other = $this->invite(['code' => str_repeat('o', 32), 'email' => 'someone.else@example.com']);

        foreach ([$expired->code, 'no-such-code'] as $code) {
            $this->actingAs($this->invitee)->get(route('user.teams.invite.show', $code))
                ->assertRedirect(route('user.teams.index'))
                ->assertSessionHas('error', 'This invitation has expired or is no longer valid. Ask the team owner to send a new one.');
        }

        $this->actingAs($this->invitee)->get(route('user.teams.invite.show', $other->code))
            ->assertRedirect(route('user.teams.index'))
            ->assertSessionHas('error');
    }

    public function test_existing_members_are_told_they_are_already_on_the_team(): void
    {
        $this->team->members()->attach($this->invitee->id, ['role' => 'member']);

        $this->actingAs($this->invitee)->get(route('user.teams.invite.show', $this->invite()->code))
            ->assertRedirect(route('user.teams.index'))
            ->assertSessionHas('info', 'You are already a member of Invite Team.');
    }

    public function test_old_invitation_links_redirect_instead_of_crashing(): void
    {
        $this->get('/team/invitation/accept?email=x@example.com')->assertRedirect('/user/teams');
        $this->get('/team/invitation/accept?team=1&user=2')->assertRedirect('/user/teams');
    }

    public function test_admin_invites_skip_people_who_already_have_an_account(): void
    {
        Mail::fake();
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.invites.create'), [
                'email' => [$this->invitee->email, 'new.person@example.com'],
                'max_uses' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('info')
            ->assertSessionHas('success', 'Invitations sent successfully to: new.person@example.com');

        Mail::assertQueued(InviteNotification::class, 1);
        Mail::assertQueued(InviteNotification::class, fn ($mail) => $mail->hasTo('new.person@example.com'));
    }

    public function test_admin_creating_a_team_opens_its_page(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.teams.store'), [
                'name' => 'Admin Made Team', 'type' => 'private',
                'team_framework' => TeamFramework::firstOrFail()->id,
                'team_domain_id' => TeamDomain::firstOrFail()->id,
                'owner_id' => $this->owner->id,
            ])
            ->assertRedirect(route('admin.teams.show', Team::where('name', 'Admin Made Team')->sole()));
    }
}
