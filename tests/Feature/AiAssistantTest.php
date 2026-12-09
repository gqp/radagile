<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Models\AiUsage;
use App\Models\Assessment;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use App\Services\Ai\Ai;
use App\Services\Ai\AiUnavailableException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeAnthropicTransport;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private FakeAnthropicTransport $api;

    private User $admin;

    private User $owner;

    private Team $team;

    private array $question = [
        'text' => 'How consistently does our team follow up on retro actions?',
        'tip_0' => 'Never.', 'tip_1' => 'Rarely.', 'tip_2' => 'Sometimes.', 'tip_3' => 'Usually.', 'tip_4' => 'Always, and measured.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key', 'services.anthropic.model' => 'claude-haiku-5-5']);

        $this->api = new FakeAnthropicTransport;
        $this->app->instance(Ai::class, new Ai(new Client(apiKey: 'test-key', requestOptions: ['transporter' => $this->api, 'maxRetries' => 0])));

        $this->admin = User::role('Admin')->firstOrFail();
        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole('User');
        Subscription::create(['user_id' => $this->owner->id, 'plan_id' => Plan::free()->id, 'starts_at' => now(), 'is_active' => true]);

        $this->team = Team::create([
            'name' => 'AI Team', 'team_domain_id' => TeamDomain::first()->id,
            'team_framework_id' => TeamFramework::where('name', 'Scrum')->value('id'), 'owner_id' => $this->owner->id,
        ]);
    }

    public function test_ai_needs_a_key_the_master_switch_and_the_feature_switch(): void
    {
        $this->assertTrue(Ai::allowed($this->owner, 'questions'));

        Setting::where('name', 'ai_feature_questions')->update(['value' => false]);
        $this->assertFalse(Ai::allowed($this->owner, 'questions'));
        Setting::where('name', 'ai_feature_questions')->update(['value' => true]);

        Setting::where('name', 'ai_enabled')->update(['value' => false]);
        $this->assertFalse(Ai::allowed($this->owner, 'questions'));
        Setting::where('name', 'ai_enabled')->update(['value' => true]);

        config(['services.anthropic.api_key' => null]);
        $this->assertFalse(Ai::allowed($this->owner, 'questions'));
    }

    public function test_generating_a_question_uses_haiku_at_low_effort_with_a_schema_and_logs_cost(): void
    {
        $this->api->reply($this->question, in: 1000, out: 500);

        $this->actingAs($this->admin)
            ->postJson(route('admin.questions.generate-ai'), ['description' => 'Following through on retrospective actions'])
            ->assertOk()
            ->assertJson(['text' => $this->question['text'], 'tip_4' => 'Always, and measured.']);

        $sent = $this->api->requests[0];
        $this->assertSame('claude-haiku-5-5', $sent['model']);
        $this->assertSame('low', $sent['output_config']['effort']);
        $this->assertSame('json_schema', $sent['output_config']['format']['type']);

        $usage = AiUsage::sole();
        $this->assertSame('questions', $usage->feature);
        $this->assertSame('success', $usage->status);
        $this->assertEqualsWithDelta(0.00035, (float) $usage->cost_usd, 0.000001); // 1000×$0.10 + 500×$0.50 per MTok
    }

    public function test_monthly_plan_limit_is_enforced_and_admins_are_unlimited(): void
    {
        Plan::free()->update(['ai_monthly_limit' => 2]);
        $this->api->reply($this->question)->reply($this->question);
        $ai = app(Ai::class);

        $ai->generate($this->owner, 'questions', 'one');
        $ai->generate($this->owner, 'questions', 'two');
        $this->assertSame(0, Ai::remaining($this->owner));
        $this->assertFalse(Ai::allowed($this->owner, 'questions'));

        try {
            $ai->generate($this->owner, 'questions', 'three');
            $this->fail('third use should be blocked');
        } catch (AiUnavailableException $e) {
            $this->assertStringContainsString('used all your AI uses', $e->getMessage());
        }
        $this->assertCount(2, $this->api->requests, 'blocked call never reaches the API');

        $this->assertNull(Ai::remaining($this->admin));
    }

    public function test_a_failed_call_shows_a_friendly_error_and_does_not_use_up_the_allowance(): void
    {
        $this->api->fail(529, 'overloaded_error');
        $assessment = Assessment::create(['team_id' => $this->team->id, 'created_by' => $this->owner->id, 'title' => 'Draft', 'status' => 'draft']);

        $this->actingAs($this->owner)
            ->postJson(route('user.assessments.questions.generate-ai', $assessment), ['description' => 'How well we plan our sprints'])
            ->assertStatus(503)
            ->assertJson(['error' => 'The AI assistant had a problem. Please try again.']);

        $this->assertSame('error', AiUsage::sole()->status);
        $this->assertSame(25, Ai::remaining($this->owner));
    }

    public function test_drafting_a_full_assessment_returns_questions_for_review(): void
    {
        $assessment = Assessment::create(['team_id' => $this->team->id, 'created_by' => $this->owner->id, 'title' => 'Draft', 'status' => 'draft']);
        $new = fn ($n) => ['kind' => 'new', 'candidate_ref' => '', 'text' => "Question {$n}?", 'category' => 'Retrospectives']
            + ['tip_0' => 'a', 'tip_1' => 'b', 'tip_2' => 'c', 'tip_3' => 'd', 'tip_4' => 'e'];
        $this->api->reply(['questions' => [$new(1), $new(2), $new(3)]]);

        $requestId = $this->actingAs($this->owner)
            ->postJson(route('user.assessments.ai.generate-batch', $assessment), ['count' => 3])
            ->assertOk()->json('request_id');

        $result = $this->actingAs($this->owner)
            ->getJson(route('user.assessments.ai.generate-batch.poll', [$assessment, $requestId]))
            ->assertOk()->json();

        $this->assertSame('completed', $result['status']);
        $this->assertCount(3, $result['drafts']);
        $this->assertSame('Question 1?', $result['drafts'][0]['text']);
        $this->assertSame($this->team->id, AiUsage::sole()->team_id);
        $this->assertStringContainsString('Retrospectives', json_encode($this->api->requests[0]['messages']), 'prompt lists the team practices');
    }

    public function test_admin_controls_ai_from_settings_and_plans(): void
    {
        $this->actingAs($this->admin)->get(route('admin.settings'))
            ->assertOk()->assertSee('AI assistant')->assertSee('claude-haiku-5-5');

        $this->actingAs($this->admin)->post(route('admin.ai.update'), ['ai_enabled' => '0', 'ai_feature_questions' => '1'])
            ->assertRedirect(route('admin.settings'));
        $this->assertFalse((bool) Setting::get('ai_enabled'));

        $plan = Plan::free();
        $this->actingAs($this->admin)->put(route('admin.plans.update', $plan), [
            'name' => $plan->name, 'description' => $plan->description, 'price' => 0, 'interval' => 'free',
            'is_active' => 1, 'max_teams' => 1, 'max_members' => 5, 'ai_monthly_limit' => 10,
        ])->assertRedirect();
        $this->assertSame(10, $plan->fresh()->ai_monthly_limit);
    }

    public function test_people_see_how_many_ai_uses_they_have_left(): void
    {
        $assessment = Assessment::create(['team_id' => $this->team->id, 'created_by' => $this->owner->id, 'title' => 'Draft', 'status' => 'draft']);

        $this->actingAs($this->owner)->get(route('user.assessments.show', $assessment))
            ->assertOk()->assertSee('25 AI uses left this month');
    }

    public function test_small_costs_are_shown_not_rounded_to_zero(): void
    {
        $this->assertSame('$0.00028', Ai::money(0.00028));
        $this->assertSame('$0.42', Ai::money(0.4211));
        $this->assertSame('$12.50', Ai::money(12.5));
        $this->assertSame('$0', Ai::money(0));

        $this->api->reply($this->question, in: 757, out: 409);
        app(Ai::class)->generate($this->owner, 'questions', 'x');

        $this->actingAs($this->admin)->get(route('admin.settings'))
            ->assertOk()->assertSee('1 use')->assertDontSee('1 uses')->assertSee('$0.00028');
    }

    public function test_admins_choose_which_plans_get_each_ai_tool(): void
    {
        $free = Plan::free();
        $this->assertTrue($free->hasFeature('ai-questions'), 'existing plans keep question drafting');
        $this->assertTrue(Ai::allowed($this->owner, 'questions'));

        $this->actingAs($this->admin)->put(route('admin.plans.update', $free), [
            'name' => $free->name, 'description' => $free->description, 'price' => 0, 'interval' => 'free',
            'is_active' => 1, 'max_teams' => 1, 'max_members' => 5, 'ai_monthly_limit' => 25,
            'features' => [], // AI tools all unticked
        ])->assertRedirect();

        $this->assertFalse($free->fresh()->hasFeature('ai-questions'));
        $this->assertFalse(Ai::allowed($this->owner, 'questions'));
        $this->assertTrue(Ai::allowed($this->admin, 'questions'), 'admins always have every tool');

        try {
            app(Ai::class)->generate($this->owner, 'questions', 'x');
            $this->fail('plan without the tool should be blocked');
        } catch (AiUnavailableException $e) {
            $this->assertStringContainsString("plan doesn't include", $e->getMessage());
        }
        $this->assertSame([], $this->api->requests);

        $this->actingAs($this->admin)->get(route('admin.plans.edit', $free))
            ->assertOk()->assertSee('AI tools')->assertSee('name="features[]" value="ai-questions"', false);
        $this->actingAs($this->admin)->get(route('admin.settings'))->assertOk()->assertSee('No AI');
    }
}
