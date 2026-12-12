<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeAnthropicTransport;
use Tests\TestCase;

class AiClarityCheckTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private FakeAnthropicTransport $api;

    private User $admin;

    private array $reply = [
        'verdict' => 'unclear',
        'issues' => [
            ['type' => 'double_barrelled', 'detail' => 'Asks about planning and estimation together.'],
            ['type' => 'framework_specific', 'detail' => '"Sprint" only fits Scrum teams.'],
        ],
        'suggested_text' => 'How often does the team agree on what it will deliver before starting work?',
        'suggested_tips' => ['0: Never.', '1. Rarely.', 'Sometimes.', 'Usually.', 'Always, and reviewed.'],
        'note' => 'Split into one observable behaviour and removed Scrum-only wording.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key']);
        $this->api = new FakeAnthropicTransport;
        $this->app->instance(Ai::class, new Ai(new Client(apiKey: 'test-key', requestOptions: ['transporter' => $this->api, 'maxRetries' => 0])));
        $this->admin = User::role('Admin')->firstOrFail();
    }

    private function check(array $overrides = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->admin)->postJson(route('admin.questions.clarity-check'), [
            'text' => 'How well does the team plan and estimate the sprint?',
            'category' => 'Sprint Planning',
            'tips' => ['None', 'Some', 'OK', 'Good', 'Great'],
            ...$overrides,
        ]);
    }

    public function test_it_checks_the_current_wording_and_suggests_a_clearer_version(): void
    {
        $this->api->reply($this->reply);

        $this->check()->assertOk()
            ->assertJsonPath('verdict', 'unclear')
            ->assertJsonPath('issues.0.label', 'Two questions in one')
            ->assertJsonPath('issues.1.label', 'Framework-specific')
            ->assertJsonPath('suggested_tips', ['Never.', 'Rarely.', 'Sometimes.', 'Usually.', 'Always, and reviewed.']);

        $prompt = json_encode($this->api->requests[0]['messages']);
        $this->assertStringContainsString('plan and estimate the sprint', $prompt);
        $this->assertStringContainsString('3 = Good', $prompt);
        $this->assertStringContainsString('KanBan', $prompt, 'lists the frameworks teams use');
    }

    public function test_the_panel_shows_on_the_question_forms_only_when_switched_on(): void
    {
        $question = Question::create(['text' => 'Q?', 'category_id' => QuestionCategory::first()->id, 'is_active' => true]);

        $this->actingAs($this->admin)->get(route('admin.questions.edit', $question))->assertOk()->assertSee('Check this question');
        $this->actingAs($this->admin)->get(route('admin.questions.create'))->assertOk()->assertSee('Check this question');

        Setting::where('name', 'ai_feature_clarity')->update(['value' => false]);
        $this->actingAs($this->admin)->get(route('admin.questions.edit', $question))->assertOk()->assertDontSee('Check this question');
        $this->check()->assertStatus(422);
        $this->assertSame([], $this->api->requests);
    }

    public function test_it_is_admin_only_and_never_offered_on_plans(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('User');
        $this->check([], $user)->assertForbidden();

        $this->assertArrayNotHasKey('ai-clarity', Ai::planFeatures());
        $this->actingAs($this->admin)->get(route('admin.plans.edit', Plan::free()))->assertOk()->assertDontSee('Question clarity check');
        $this->actingAs($this->admin)->get(route('admin.settings'))->assertOk()->assertSee('Question clarity check');
    }

    public function test_a_question_is_required(): void
    {
        $this->check(['text' => ''])->assertStatus(422)->assertJsonValidationErrors('text');
        $this->assertSame([], $this->api->requests);
    }
}
