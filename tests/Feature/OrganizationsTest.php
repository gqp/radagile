<?php

namespace Tests\Feature;

use App\Mail\OrganizationInvite;
use App\Models\Assessment;
use App\Models\AssessmentResponse;
use App\Models\AssessmentResult;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrganizationsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $name): User
    {
        $u = User::factory()->create(['name' => $name, 'is_active' => true]);
        $u->assignRole('User');
        Subscription::create(['user_id' => $u->id, 'plan_id' => Plan::free()->id, 'starts_at' => now(), 'is_active' => true]);

        return $u;
    }

    private function team(User $owner, string $name, ?Organization $org = null): Team
    {
        return Team::create([
            'name' => $name, 'team_domain_id' => TeamDomain::first()->id,
            'team_framework_id' => TeamFramework::where('name', 'Scrum')->value('id'),
            'owner_id' => $owner->id, 'organization_id' => $org?->id,
        ]);
    }

    /** A closed assessment where every member scores $score, with a secret comment. */
    private function results(Team $team, float $score): Assessment
    {
        $a = Assessment::create(['team_id' => $team->id, 'created_by' => $team->owner_id, 'title' => 'Check '.uniqid(), 'status' => 'closed']);
        $q = Question::create([
            'text' => 'How well do we run retros?', 'is_active' => true,
            'category_id' => QuestionCategory::where('name', 'Retrospectives')->value('id'),
        ]);
        $a->questions()->create(['question_id' => $q->id, 'order' => 1]);
        AssessmentResponse::create(['assessment_id' => $a->id, 'user_id' => $team->owner_id, 'question_id' => $q->id, 'score' => $score, 'comment' => 'SECRET COMMENT '.$team->name, 'respondent_type' => 'member']);
        AssessmentResult::create(['assessment_id' => $a->id, 'user_id' => $team->owner_id, 'overall_score' => $score, 'respondent_type' => 'member']);

        return $a;
    }

    public function test_anyone_can_create_an_organization_and_bring_their_teams(): void
    {
        $owner = $this->user('Olivia Owner');
        $mine = $this->team($owner, 'Payments');
        $other = $this->team($this->user('Someone Else'), 'Not Mine');

        $this->actingAs($owner)->post(route('user.organizations.store'), [
            'name' => 'Acme', 'teams' => [$mine->id, $other->id],
        ])->assertRedirect();

        $org = Organization::where('name', 'Acme')->firstOrFail();
        $this->assertSame($owner->id, $org->owner_id);
        $this->assertSame($org->id, $mine->fresh()->organization_id);
        $this->assertNull($other->fresh()->organization_id, "can't add someone else's team");
        $this->actingAs($owner)->get(route('user.organizations.index'))->assertOk()->assertSee('Acme');
    }

    public function test_dashboard_shows_team_averages_to_admins_but_never_individual_answers(): void
    {
        $owner = $this->user('Olivia Owner');
        $member = $this->user('Marcus Member');
        $outsider = $this->user('Outside Person');
        $org = Organization::create(['name' => 'Acme', 'owner_id' => $owner->id]);
        $org->members()->attach($member->id, ['role' => 'member']);
        $this->results($this->team($owner, 'Payments', $org), 3);
        $this->results($this->team($member, 'Search', $org), 1);

        $this->actingAs($owner)->get(route('user.organizations.show', $org))->assertOk()
            ->assertSee('Organization average')->assertSee('2.0')
            ->assertSee('Payments')->assertSee('Search')
            ->assertDontSee('SECRET COMMENT');

        // Members see the teams, not the dashboard.
        $this->actingAs($member)->get(route('user.organizations.show', $org))->assertOk()
            ->assertSee('Search')->assertDontSee('Organization average');

        $this->actingAs($outsider)->get(route('user.organizations.show', $org))->assertForbidden();
    }

    public function test_results_compare_only_with_the_teams_own_organization(): void
    {
        $owner = $this->user('Olivia Owner');
        $org = Organization::create(['name' => 'Acme', 'owner_id' => $owner->id]);
        $payments = $this->team($owner, 'Payments', $org);
        $a = $this->results($payments, 3);

        // Another company's team must never affect Acme's numbers.
        $this->results($this->team($this->user('Rival Owner'), 'Rival Team'), 0);

        // One team with results: no comparison yet.
        $this->actingAs($owner)->get(route('user.assessments.results', $a))->assertOk()
            ->assertSee('Shown once 2 teams in Acme have results')->assertDontSee('Org Avg');

        $this->results($this->team($owner, 'Search', $org), 1);
        $org->forgetMaturity();
        $this->actingAs($owner)->get(route('user.assessments.results', $a))->assertOk()
            ->assertSee('Acme average')->assertSee('2.0')->assertSee('Org Avg');

        // A team outside any organization gets no comparison.
        $solo = $this->results($this->team($owner, 'Solo'), 2);
        $this->actingAs($owner)->get(route('user.assessments.results', $solo))->assertOk()
            ->assertSee("This team isn't in an organization", false)->assertDontSee('Org Avg');
    }

    public function test_invite_accept_and_roles(): void
    {
        Mail::fake();
        $owner = $this->user('Olivia Owner');
        $invitee = $this->user('Ivy Invitee');
        $org = Organization::create(['name' => 'Acme', 'owner_id' => $owner->id]);

        $this->actingAs($owner)->post(route('user.organizations.invite', $org), ['email' => strtoupper($invitee->email), 'role' => 'admin'])
            ->assertSessionHas('success');
        Mail::assertQueued(OrganizationInvite::class, fn ($m) => $m->registered && $m->role === 'Admin');
        $invitation = OrganizationInvitation::firstOrFail();

        // Someone else can't accept it.
        $this->actingAs($this->user('Other'))->post(route('user.organizations.invitations.accept', $invitation->code))->assertNotFound();

        $this->actingAs($invitee)->get(route('user.organizations.index'))->assertSee('Join')->assertSee('Acme');
        $this->actingAs($invitee)->post(route('user.organizations.invitations.accept', $invitation->code))->assertRedirect(route('user.organizations.show', $org));
        $this->assertSame('admin', $org->roleOf($invitee));
        $this->assertTrue($org->canManage($invitee));

        // Admins can invite members but not admins, and can't change roles.
        $this->actingAs($invitee)->post(route('user.organizations.invite', $org), ['email' => 'new@example.com', 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->actingAs($invitee)->post(route('user.organizations.invite', $org), ['email' => 'new@example.com', 'role' => 'member'])->assertSessionHas('success');
        Mail::assertQueued(OrganizationInvite::class, fn ($m) => ! $m->registered);
        $this->actingAs($invitee)->patch(route('user.organizations.members.update', [$org, $invitee]), ['role' => 'member'])->assertForbidden();
    }

    public function test_teams_leave_with_their_owner_and_deleting_keeps_teams(): void
    {
        $owner = $this->user('Olivia Owner');
        $member = $this->user('Marcus Member');
        $org = Organization::create(['name' => 'Acme', 'owner_id' => $owner->id]);
        $org->members()->attach($member->id, ['role' => 'member']);
        $theirs = $this->team($member, 'Search', $org);
        $ours = $this->team($owner, 'Payments', $org);

        $this->actingAs($member)->post(route('user.organizations.leave', $org))->assertRedirect();
        $this->assertFalse($org->hasMember($member));
        $this->assertNull($theirs->fresh()->organization_id);

        $this->actingAs($owner)->post(route('user.organizations.leave', $org))->assertForbidden();
        $this->actingAs($member)->delete(route('user.organizations.destroy', $org))->assertForbidden();
        $this->actingAs($owner)->delete(route('user.organizations.destroy', $org))->assertRedirect();
        $this->assertModelMissing($org);
        $this->assertNull($ours->fresh()->organization_id);
        $this->assertModelExists($ours);
    }

    public function test_team_form_only_offers_the_owners_organizations(): void
    {
        $owner = $this->user('Olivia Owner');
        $mine = Organization::create(['name' => 'Acme', 'owner_id' => $owner->id]);
        $notMine = Organization::create(['name' => 'Elsewhere', 'owner_id' => $this->user('X')->id]);
        $team = $this->team($owner, 'Payments');
        $form = fn (array $extra) => [
            'name' => 'Payments', 'type' => 'private', 'description' => null,
            'team_domain_id' => $team->team_domain_id, 'team_framework_id' => $team->team_framework_id, ...$extra,
        ];

        $this->actingAs($owner)->get(route('user.teams.edit', $team))->assertOk()->assertSee('Acme')->assertDontSee('Elsewhere');

        $this->actingAs($owner)->put(route('user.teams.update', $team), $form(['organization_id' => $notMine->id]))->assertSessionHasErrors('organization_id');
        $this->assertNull($team->fresh()->organization_id);

        $this->actingAs($owner)->put(route('user.teams.update', $team), $form(['organization_id' => $mine->id]))->assertSessionHasNoErrors();
        $this->assertSame($mine->id, $team->fresh()->organization_id);

        $this->actingAs($owner)->put(route('user.teams.update', $team), $form(['organization_id' => '']))->assertSessionHasNoErrors();
        $this->assertNull($team->fresh()->organization_id);
    }

    public function test_site_admin_can_manage_organizations(): void
    {
        $admin = User::role('Admin')->firstOrFail();
        $owner = $this->user('Olivia Owner');

        $this->actingAs($admin)->post(route('admin.organizations.store'), ['name' => 'Acme', 'owner_email' => $owner->email])->assertRedirect();
        $org = Organization::where('name', 'Acme')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.organizations.index'))->assertOk()->assertSee('Acme');
        $this->actingAs($admin)->get(route('admin.organizations.show', $org))->assertOk()->assertSee($owner->name);

        // Changing the owner keeps the previous owner as an admin.
        $newOwner = $this->user('Nora New');
        $this->actingAs($admin)->put(route('admin.organizations.update', $org), ['name' => 'Acme Inc', 'owner_email' => $newOwner->email])->assertRedirect();
        $org->refresh();
        $this->assertSame($newOwner->id, $org->owner_id);
        $this->assertSame('admin', $org->roleOf($owner));

        $this->actingAs($admin)->post(route('admin.organizations.store'), ['name' => 'Ghost', 'owner_email' => 'nobody@example.com'])->assertSessionHasErrors('owner_email');
        $this->actingAs($owner)->get(route('admin.organizations.index'))->assertForbidden();
    }

    public function test_organizations_sits_above_teams_in_the_user_menu(): void
    {
        $this->actingAs($this->user('Olivia Owner'))->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder(['>Dashboard</a>', '>Organizations</a>', '>My Teams</a>', '>Browse Teams</a>'], false);
    }

    public function test_admin_users_list_shows_how_many_organizations_each_user_has(): void
    {
        $admin = User::role('Admin')->firstOrFail();
        $ava = $this->user('Ava Both');
        Organization::create(['name' => 'Acme', 'owner_id' => $ava->id]);
        Organization::create(['name' => 'Bluebird', 'owner_id' => $this->user('Other Owner')->id])->members()->attach($ava->id, ['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'Ava Both']))->assertOk()
            ->assertSee('Orgs')
            ->assertSee('title="Acme (owner), Bluebird (admin)"', false)
            ->assertSee('2 orgs');
    }
}
