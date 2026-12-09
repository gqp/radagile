<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Models\AiExplanation;
use App\Models\AiUsage;
use App\Models\Assessment;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use App\Services\Ai\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeAnthropicTransport;
use Tests\TestCase;

class AiExplainQuestionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private FakeAnthropicTransport $api;

    private Question $question;

    private array $explanation = [
        'plain_meaning' => 'Do you actually do the things you agree on in retros?',
        'for_your_team' => 'In Scrum, actions come out of each sprint retrospective.',
        'levels' => ['Never done.', 'Sometimes noted.', 'Half done.', 'Mostly done.', 'Done and measured.'],
        'ask_yourself' => ['When did we last finish a retro action?', 'Who owns them?'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key']);
        $this->api = new FakeAnthropicTransport;
        $this->app->instance(Ai::class, new Ai(new Client(apiKey: 'test-key', requestOptions: ['transporter' => $this->api, 'maxRetries' => 0])));

        $this->question = Question::create([
            'text' => 'How consistently do we complete retrospective actions?',
            'category_id' => QuestionCategory::where('name', 'Retrospectives')->value('id'),
            'tip_0' => 'Never', 'tip_1' => 'Rarely', 'tip_2' => 'Sometimes', 'tip_3' => 'Usually', 'tip_4' => 'Always', 'is_active' => true,
        ]);
    }

    /** A team (framework + domain) with an active assessment containing the question, and a member. */
    private function setUpTeam(string $framework = 'Scrum', string $domain = 'development'): array
    {
        $owner = $this->user();
        $member = $this->user();
        $team = Team::create([
            'name' => "Team {$framework} ".uniqid(),
            'team_domain_id' => TeamDomain::where('name', $domain)->value('id') ?? TeamDomain::first()->id,
            'team_framework_id' => TeamFramework::where('name', $framework)->value('id'),
            'owner_id' => $owner->id,
        ]);
        $team->members()->attach($member->id, ['role' => 'member']);
        $assessment = Assessment::create(['team_id' => $team->id, 'created_by' => $owner->id, 'title' => 'Q', 'status' => 'active']);
        $assessment->questions()->create(['question_id' => $this->question->id, 'order' => 1]);

        return [$assessment, $member];
    }

    private function user(): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('User');
        Subscription::create(['user_id' => $u->id, 'plan_id' => Plan::free()->id, 'starts_at' => now(), 'is_active' => true]);

        return $u;
    }

    private function explain(Assessment $assessment, User $as)
    {
        return $this->actingAs($as)->postJson(route('user.assessments.questions.explain', [$assessment, $this->question]));
    }

    public function test_the_first_team_generates_and_similar_teams_reuse_it_for_free(): void
    {
        [$a1, $m1] = $this->setUpTeam();
        [$a2, $m2] = $this->setUpTeam();
        $this->api->reply($this->explanation);

        $this->explain($a1, $m1)->assertOk()->assertJson(['shared' => false, 'explanation' => ['plain_meaning' => $this->explanation['plain_meaning']]]);
        $this->explain($a2, $m2)->assertOk()->assertJson(['shared' => true, 'explanation' => ['levels' => $this->explanation['levels']]]);

        $this->assertCount(1, $this->api->requests, 'only the first team calls the AI');
        $this->assertSame(1, AiExplanation::count());
        $this->assertSame(25, Ai::remaining($m2), 'reused explanation does not use an AI use');
        $this->assertSame(24, Ai::remaining($m1));

        $prompt = json_encode($this->api->requests[0]['messages']);
        $this->assertStringContainsString('Scrum', $prompt);
        $this->assertStringContainsString('never recommend', $prompt);
        $this->assertSame('low', $this->api->requests[0]['output_config']['effort']);
    }

    public function test_a_different_framework_gets_its_own_explanation(): void
    {
        [$a1, $m1] = $this->setUpTeam('Scrum');
        [$a2, $m2] = $this->setUpTeam('KanBan');
        $this->api->reply($this->explanation)->reply($this->explanation);

        $this->explain($a1, $m1)->assertOk();
        $this->explain($a2, $m2)->assertOk()->assertJson(['shared' => false]);

        $this->assertCount(2, $this->api->requests);
        $this->assertStringContainsString('KanBan', json_encode($this->api->requests[1]['messages']));
    }

    public function test_editing_the_question_refreshes_the_explanation(): void
    {
        [$a1, $m1] = $this->setUpTeam();
        $this->api->reply($this->explanation)->reply($this->explanation);
        $this->explain($a1, $m1)->assertOk();

        $this->travel(1)->minutes();
        $this->question->update(['text' => 'How reliably do we finish retro actions?']);

        $this->explain($a1, $m1)->assertOk()->assertJson(['shared' => false]);
        $this->assertCount(2, $this->api->requests);
    }

    public function test_a_shared_explanation_still_shows_when_monthly_uses_are_used_up(): void
    {
        [$a1, $m1] = $this->setUpTeam();
        [$a2, $m2] = $this->setUpTeam();
        $this->api->reply($this->explanation);
        $this->explain($a1, $m1)->assertOk();

        Plan::free()->update(['ai_monthly_limit' => 0]);
        $this->explain($a2, $m2)->assertOk()->assertJson(['shared' => true]);
    }

    public function test_plans_and_switches_control_it(): void
    {
        [$a1, $m1] = $this->setUpTeam();
        $this->actingAs($m1)->get(route('user.assessments.take', $a1))->assertOk()->assertSee('What does this mean for my team?');

        $free = Plan::free();
        $free->update(['features' => array_values(array_diff($free->features, ['ai-explain']))]);
        $this->actingAs($m1)->get(route('user.assessments.take', $a1))->assertOk()->assertDontSee('What does this mean for my team?');
        $this->explain($a1, $m1)->assertStatus(422);

        $free->update(['features' => [...$free->features, 'ai-explain']]);
        Setting::where('name', 'ai_feature_explain')->update(['value' => false]);
        $this->actingAs($m1)->get(route('user.assessments.take', $a1))->assertOk()->assertDontSee('What does this mean for my team?');

        $this->assertSame([], $this->api->requests);
        $this->assertSame(0, AiUsage::count());
    }

    public function test_outsiders_and_foreign_questions_are_refused(): void
    {
        [$a1] = $this->setUpTeam();
        $this->explain($a1, $this->user())->assertForbidden();

        [$a2, $m2] = $this->setUpTeam();
        $other = Question::create(['text' => 'Not in this assessment?', 'category_id' => $this->question->category_id, 'is_active' => true]);
        $this->actingAs($m2)->postJson(route('user.assessments.questions.explain', [$a2, $other]))->assertNotFound();
    }

    public function test_level_numbers_the_page_already_shows_are_stripped(): void
    {
        [$a1, $m1] = $this->setUpTeam();
        $this->api->reply([...$this->explanation, 'levels' => ['0: Never done.', '1. Sometimes noted.', '2) Half done.', '3 - Mostly done.', 'Done and measured.']]);

        $this->explain($a1, $m1)->assertOk()->assertJson(['explanation' => ['levels' => $this->explanation['levels']]]);
    }

    public function test_unanswered_questions_have_no_score_preselected(): void
    {
        [$a1, $m1] = $this->setUpTeam();

        $html = $this->actingAs($m1)->get(route('user.assessments.take', $a1))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/value="0"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/class="rubric-row[^"]*bg-primary-subtle/', $html);
    }
}
