<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Question;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\TeamMemberRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Team owners can always create and manage their team's assessments (on any
 * plan); other members only when the owner ticks "Can create assessments".
 */
class AssessmentCreatePermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $owner;

    private User $member;

    private User $other;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->makeUser('Olive Owner');
        $this->member = $this->makeUser('Mia Member');
        $this->other = $this->makeUser('Oscar Other');

        $this->team = Team::create([
            'name' => 'Perm Team',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
            'owner_id' => $this->owner->id,
        ]);
        $this->team->members()->attach($this->member->id, ['role' => 'member']);
        $this->team->members()->attach($this->other->id, ['role' => 'lead']);
    }

    private function makeUser(string $name): User
    {
        $user = User::factory()->create(['name' => $name, 'is_active' => true]);
        $user->assignRole('User');

        return $user;
    }

    private function createAssessment(User $as, string $title = 'Q1 check-in')
    {
        return $this->actingAs($as)->post(route('user.assessments.store'), [
            'team_id' => $this->team->id,
            'title' => $title,
        ]);
    }

    private function allow(User $user, bool $allowed = true)
    {
        return $this->actingAs($this->owner)->patch(
            route('user.teams.members.assessment-access', [$this->team->id, $user->id]),
            ['can_create_assessments' => $allowed ? '1' : '0'],
        );
    }

    public function test_owner_can_create_without_any_plan_feature(): void
    {
        $this->assertNull($this->owner->activeSubscription()?->plan?->features);

        $this->actingAs($this->owner)->get(route('user.assessments.create'))->assertOk();
        $this->createAssessment($this->owner)->assertRedirect();

        $this->assertDatabaseHas('assessments', ['team_id' => $this->team->id, 'created_by' => $this->owner->id]);
    }

    public function test_members_cannot_create_until_the_owner_allows_it(): void
    {
        $this->actingAs($this->member)->get(route('user.assessments.create'))->assertRedirect(route('user.assessments.index'));
        $this->createAssessment($this->member)->assertForbidden();
        $this->assertFalse($this->member->canCreateAssessments());

        $this->allow($this->member)->assertRedirect();
        $this->assertTrue($this->member->fresh()->canCreateAssessments());
        $this->createAssessment($this->member)->assertRedirect();

        $this->allow($this->member, false);
        $this->createAssessment($this->member, 'Another')->assertForbidden();
    }

    public function test_the_lead_role_alone_no_longer_grants_creation(): void
    {
        $this->assertFalse(TeamMemberRole::where('slug', 'lead')->firstOrFail()->hasPermission('manage-assessments'));
        $this->createAssessment($this->other)->assertForbidden();
    }

    public function test_only_the_owner_can_change_who_creates(): void
    {
        $this->actingAs($this->other)
            ->patch(route('user.teams.members.assessment-access', [$this->team->id, $this->member->id]), ['can_create_assessments' => '1'])
            ->assertForbidden();
    }

    public function test_owner_manages_assessments_members_create_but_other_creators_do_not(): void
    {
        $this->allow($this->member);
        $this->allow($this->other);
        $this->createAssessment($this->member)->assertRedirect();
        $assessment = Assessment::where('created_by', $this->member->id)->firstOrFail();
        $question = Question::firstOrFail();
        $assessment->questions()->create(['question_id' => $question->id, 'order' => 1]);

        // Another member who can create assessments can't run someone else's.
        $this->actingAs($this->other)->post(route('user.assessments.publish', $assessment))->assertForbidden();

        // The team owner can.
        $this->actingAs($this->owner)->post(route('user.assessments.publish', $assessment))->assertRedirect();
        $this->assertSame('active', $assessment->fresh()->status);
    }

    public function test_team_page_shows_the_switch_to_the_owner_only(): void
    {
        $this->actingAs($this->owner)->get(route('user.teams.show', $this->team->id))
            ->assertOk()
            ->assertSee('Can create assessments')
            ->assertSee(route('user.teams.members.assessment-access', [$this->team->id, $this->member->id]));

        $this->actingAs($this->member)->get(route('user.teams.show', $this->team->id))
            ->assertOk()
            ->assertDontSee(route('user.teams.members.assessment-access', [$this->team->id, $this->member->id]));
    }
}
