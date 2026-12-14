<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentResponse;
use App\Models\AssessmentResult;
use App\Models\Organization;
use App\Models\OrganizationApiKey;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $owner;

    private Organization $org;

    private Team $payments;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('Olivia Owner');
        $this->org = Organization::create(['name' => 'Acme', 'owner_id' => $this->owner->id]);
        $this->payments = $this->team('Payments', $this->org);
        $this->results($this->payments, ['Retrospectives' => 1, 'Daily Standup' => 3]);
        $this->results($this->payments, ['Retrospectives' => 2, 'Daily Standup' => 4]);
        $this->results($this->team('Search', $this->org), ['Retrospectives' => 2]);
    }

    private function user(string $name): User
    {
        $u = User::factory()->create(['name' => $name, 'is_active' => true]);
        $u->assignRole('User');
        Subscription::create(['user_id' => $u->id, 'plan_id' => Plan::free()->id, 'starts_at' => now(), 'is_active' => true]);

        return $u;
    }

    private function team(string $name, ?Organization $org = null): Team
    {
        return Team::create([
            'name' => $name, 'team_domain_id' => TeamDomain::first()->id,
            'team_framework_id' => TeamFramework::where('name', 'Scrum')->value('id'),
            'owner_id' => $this->owner->id, 'organization_id' => $org?->id,
        ]);
    }

    private function results(Team $team, array $scores): Assessment
    {
        $a = Assessment::create(['team_id' => $team->id, 'created_by' => $team->owner_id, 'title' => 'Check '.uniqid(), 'status' => 'closed']);
        foreach ($scores as $category => $score) {
            $q = Question::create(['text' => "How is {$category}?", 'is_active' => true, 'category_id' => QuestionCategory::where('name', $category)->value('id')]);
            $a->questions()->create(['question_id' => $q->id, 'order' => 1]);
            AssessmentResponse::create(['assessment_id' => $a->id, 'user_id' => $team->owner_id, 'question_id' => $q->id, 'score' => $score, 'comment' => 'SECRET COMMENT', 'respondent_type' => 'member']);
        }
        AssessmentResult::create(['assessment_id' => $a->id, 'user_id' => $team->owner_id, 'overall_score' => array_sum($scores) / count($scores), 'respondent_type' => 'member']);
        $a->forceFill(['updated_at' => now()->addSeconds(Assessment::count())])->saveQuietly();
        $this->org->forgetMaturity();

        return $a;
    }

    private function key(?Organization $org = null): string
    {
        return OrganizationApiKey::generate($org ?? $this->org, 'Test', $this->owner)[1];
    }

    public function test_requests_need_a_valid_key(): void
    {
        $this->getJson('/api/v1/organization')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->getJson('/api/v1/organization', ['Authorization' => 'Bearer rad_wrong'])->assertUnauthorized();
        // JSON even without an Accept header.
        $this->get('/api/v1/teams', ['Authorization' => 'Bearer nope'])->assertUnauthorized()->assertJsonStructure(['message']);
    }

    public function test_reports_team_averages_only(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->key()];

        $this->getJson('/api/v1/organization', $headers)->assertOk()
            ->assertJsonPath('data.name', 'Acme')
            ->assertJsonPath('data.teams', 2)
            ->assertJsonPath('data.teams_with_results', 2)
            ->assertJsonPath('data.average', 2.5); // latest: Payments 3, Search 2

        $teams = $this->getJson('/api/v1/teams', $headers)->assertOk()->json('data');
        $this->assertSame(['Payments', 'Search'], array_column($teams, 'name'));
        $this->assertSame('up', $teams[0]['latest']['trend']);
        $this->assertSame('Retrospectives', $teams[0]['latest']['weakest_practice']);

        $this->getJson("/api/v1/teams/{$this->payments->id}", $headers)->assertOk()
            ->assertJsonCount(2, 'data.history')
            ->assertJsonPath('data.history.0.overall', 2);

        $response = $this->getJson("/api/v1/teams/{$this->payments->id}/assessments", $headers)->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.respondents', 1)
            ->assertJsonPath('data.0.practices.0.name', 'Daily Standup');

        // Nothing personal, anywhere.
        foreach (['/api/v1/organization', '/api/v1/teams', "/api/v1/teams/{$this->payments->id}", "/api/v1/teams/{$this->payments->id}/assessments"] as $url) {
            $body = $this->getJson($url, $headers)->getContent();
            $this->assertStringNotContainsString('SECRET COMMENT', $body);
            $this->assertStringNotContainsString($this->owner->email, $body);
            $this->assertStringNotContainsString('Olivia', $body);
        }
    }

    public function test_a_key_only_sees_its_own_organization(): void
    {
        $other = Organization::create(['name' => 'Rival', 'owner_id' => $this->user('Rival Owner')->id]);
        $rivalTeam = $this->team('Rival Team', $other);
        $outside = $this->team('No Org');
        $headers = ['Authorization' => 'Bearer '.$this->key()];

        $this->getJson("/api/v1/teams/{$rivalTeam->id}", $headers)->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson("/api/v1/teams/{$outside->id}/assessments", $headers)->assertNotFound();
        $this->assertNotContains('Rival Team', array_column($this->getJson('/api/v1/teams', $headers)->json('data'), 'name'));
    }

    public function test_plan_must_include_api_access_and_revoking_stops_a_key(): void
    {
        $plain = $this->key();
        $headers = ['Authorization' => 'Bearer '.$plain];

        Plan::free()->update(['features' => ['ai-questions']]);
        $this->getJson('/api/v1/organization', $headers)->assertForbidden();
        Plan::free()->update(['features' => ['api-access']]);
        $this->getJson('/api/v1/organization', $headers)->assertOk();
        $this->assertNotNull(OrganizationApiKey::first()->last_used_at);

        OrganizationApiKey::first()->delete();
        $this->getJson('/api/v1/organization', $headers)->assertUnauthorized();
    }

    public function test_requests_are_rate_limited_per_key(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->key()];
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/organization', $headers)->assertOk();
        }
        $this->getJson('/api/v1/organization', $headers)->assertStatus(429)->assertJsonStructure(['message']);
    }

    public function test_owners_and_admins_manage_keys_and_see_a_new_key_once(): void
    {
        $admin = $this->user('Ada Admin');
        $member = $this->user('Mo Member');
        $this->org->members()->attach([$admin->id => ['role' => 'admin'], $member->id => ['role' => 'member']]);

        $this->actingAs($member)->get(route('user.organizations.api', $this->org))->assertForbidden();
        $this->actingAs($member)->post(route('user.organizations.api.keys.store', $this->org), ['name' => 'x'])->assertForbidden();

        $this->actingAs($admin)->post(route('user.organizations.api.keys.store', $this->org), ['name' => 'Power BI'])
            ->assertRedirect(route('user.organizations.api', $this->org));
        $key = OrganizationApiKey::firstOrFail();
        $this->assertSame('Power BI', $key->name);
        $this->assertSame(64, strlen($key->token_hash));

        $page = $this->actingAs($admin)->get(route('user.organizations.api', $this->org))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee('Your new key')->getContent();
        preg_match('/value="(rad_[A-Za-z0-9]{40})"/', $page, $m);
        $this->assertNotEmpty($m, 'plain key shown once');
        $this->assertSame($key->id, OrganizationApiKey::findByPlain($m[1])?->id);
        $this->actingAs($admin)->get(route('user.organizations.api', $this->org))->assertDontSee($m[1])->assertSee($key->prefix);

        $this->actingAs($this->owner)->delete(route('user.organizations.api.keys.destroy', [$this->org, $key]))->assertRedirect();
        $this->assertModelMissing($key);
    }
}
