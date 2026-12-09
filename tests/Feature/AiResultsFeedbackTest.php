<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Models\AiFeedback;
use App\Models\Assessment;
use App\Models\AssessmentResponse;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use App\Services\Ai\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeAnthropicTransport;
use Tests\TestCase;

class AiResultsFeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private FakeAnthropicTransport $api;

    private User $owner;

    private User $member;

    private Team $team;

    private array $feedback = [
        'summary' => 'A solid base, with retros the clearest opportunity.',
        'strengths' => [['area' => 'Daily Standup', 'why' => 'Consistently focused.']],
        'focus_areas' => [
            ['area' => 'Retrospectives', 'why' => 'Actions rarely get done.', 'next_step' => 'Give each retro action an owner.', 'next_level' => 'Most actions done within the sprint.'],
            ['area' => 'Backlog Grooming', 'why' => 'Items arrive unclear.', 'next_step' => 'Hold a 30-minute refinement weekly.', 'next_level' => 'Next items always ready.'],
        ],
        'retro_questions' => ['Which retro action from last time did we finish?'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key']);
        $this->api = new FakeAnthropicTransport;
        $this->app->instance(Ai::class, new Ai(new Client(apiKey: 'test-key', requestOptions: ['transporter' => $this->api, 'maxRetries' => 0])));

        $this->owner = $this->user('Olivia Owner');
        $this->member = $this->user('Marcus Member');
        $this->team = Team::create([
            'name' => 'Feedback Team', 'team_domain_id' => TeamDomain::first()->id,
            'team_framework_id' => TeamFramework::where('name', 'Scrum')->value('id'), 'owner_id' => $this->owner->id,
        ]);
        $this->team->members()->attach($this->member->id, ['role' => 'member']);
    }

    private function user(string $name): User
    {
        $u = User::factory()->create(['name' => $name, 'is_active' => true]);
        $u->assignRole('User');
        Subscription::create(['user_id' => $u->id, 'plan_id' => Plan::free()->id, 'starts_at' => now(), 'is_active' => true]);

        return $u;
    }

    /** Closed assessment with answers: retros low, standup high. */
    private function closedAssessment(string $status = 'closed', array $scores = ['Retrospectives' => 1, 'Daily Standup' => 4]): Assessment
    {
        $a = Assessment::create(['team_id' => $this->team->id, 'created_by' => $this->owner->id, 'title' => 'Q'.uniqid(), 'status' => $status]);
        foreach ($scores as $category => $score) {
            $q = Question::create([
                'text' => "How well do we do {$category}?", 'is_active' => true,
                'category_id' => QuestionCategory::where('name', $category)->value('id'),
                'tip_0' => "{$category} L0", 'tip_1' => "{$category} L1", 'tip_2' => "{$category} L2", 'tip_3' => "{$category} L3", 'tip_4' => "{$category} L4",
            ]);
            $a->questions()->create(['question_id' => $q->id, 'order' => 1]);
            foreach ([$this->owner, $this->member] as $u) {
                AssessmentResponse::create(['assessment_id' => $a->id, 'user_id' => $u->id, 'question_id' => $q->id, 'score' => $score, 'comment' => 'SECRET COMMENT', 'respondent_type' => 'member']);
            }
        }

        return $a;
    }

    public function test_feedback_is_generated_once_and_shared_with_the_team(): void
    {
        $a = $this->closedAssessment();
        $this->api->reply($this->feedback);

        $this->actingAs($this->owner)->get(route('user.assessments.results', $a))->assertOk()->assertSee('Get AI feedback');

        $this->actingAs($this->owner)->postJson(route('user.assessments.feedback', $a))
            ->assertOk()->assertJson(['shared' => false])
            ->assertJsonPath('html', fn ($html) => str_contains($html, 'Give each retro action an owner.'));

        $this->actingAs($this->member)->postJson(route('user.assessments.feedback', $a))->assertOk()->assertJson(['shared' => true]);
        $this->assertCount(1, $this->api->requests, 'generated once per assessment');

        // Already-generated feedback shows on the page without a click.
        $this->actingAs($this->member)->get(route('user.assessments.results', $a))
            ->assertOk()->assertSee('Hold a 30-minute refinement weekly.')->assertDontSee('Get AI feedback');
        $this->assertSame(25, Ai::remaining($this->member));
    }

    public function test_only_scores_are_sent_never_names_or_comments(): void
    {
        $a = $this->closedAssessment();
        $this->api->reply($this->feedback);
        $this->actingAs($this->owner)->postJson(route('user.assessments.feedback', $a))->assertOk();

        $prompt = json_encode($this->api->requests[0]['messages']);
        $this->assertStringContainsString('Scrum', $prompt);
        $this->assertStringContainsString('2 of 2 team members answered', $prompt);
        $this->assertStringContainsString('Retrospectives L2', $prompt, 'lowest question includes its next-level guide');
        $this->assertStringNotContainsString('Olivia', $prompt);
        $this->assertStringNotContainsString('Marcus', $prompt);
        $this->assertStringNotContainsString('SECRET COMMENT', $prompt);
    }

    public function test_the_previous_assessment_is_compared(): void
    {
        $this->closedAssessment('closed', ['Retrospectives' => 0, 'Daily Standup' => 3]);
        $this->travel(1)->days();
        $a = $this->closedAssessment();
        $this->api->reply($this->feedback);

        $this->actingAs($this->owner)->postJson(route('user.assessments.feedback', $a))->assertOk();
        $this->assertStringContainsString('Previous assessment by category', json_encode($this->api->requests[0]['messages']));
    }

    public function test_open_assessments_outsiders_and_plans_without_it_are_refused(): void
    {
        $open = $this->closedAssessment('active');
        $this->actingAs($this->owner)->postJson(route('user.assessments.feedback', $open))->assertForbidden();

        $a = $this->closedAssessment();
        $this->actingAs($this->user('Stranger'))->postJson(route('user.assessments.feedback', $a))->assertForbidden();

        $free = Plan::free();
        $free->update(['features' => array_values(array_diff($free->features, ['ai-feedback']))]);
        $this->actingAs($this->owner)->get(route('user.assessments.results', $a))->assertOk()->assertDontSee('What should we work on next?');
        $this->actingAs($this->owner)->postJson(route('user.assessments.feedback', $a))->assertStatus(422);

        $this->assertSame([], $this->api->requests);
        $this->assertSame(0, AiFeedback::count());
    }
}
