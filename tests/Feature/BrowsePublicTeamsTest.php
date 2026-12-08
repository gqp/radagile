<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Browse Teams lists public teams to everyone; private teams are
 * invite-only and hidden. Join requests need a public team that is open.
 */
class BrowsePublicTeamsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $owner;
    private User $visitor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();

        $this->owner = $this->makeUser('Olive Owner');
        $this->visitor = $this->makeUser('Vera Visitor');
    }

    private function makeUser(string $name): User
    {
        $user = User::factory()->create(['name' => $name, 'is_active' => true]);
        $user->assignRole('User');

        return $user;
    }

    private function team(string $name, string $type, bool $open): Team
    {
        return Team::create([
            'name' => $name,
            'type' => $type,
            'open_to_join_requests' => $open,
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::firstOrFail()->id,
            'owner_id' => $this->owner->id,
        ]);
    }

    public function test_browse_lists_public_teams_only(): void
    {
        $this->team('Public Open', 'public', true);
        $this->team('Public Invite Only', 'public', false);
        $this->team('Private Open', 'private', true);
        $this->team('Private Closed', 'private', false);

        $this->actingAs($this->visitor)->get(route('user.teams.browse'))
            ->assertOk()
            ->assertSee('Public Open')
            ->assertSee('Public Invite Only')
            ->assertDontSee('Private Open')
            ->assertDontSee('Private Closed')
            ->assertSeeText('2 public teams');
    }

    public function test_join_button_only_for_teams_taking_requests(): void
    {
        $open = $this->team('Public Open', 'public', true);
        $inviteOnly = $this->team('Public Invite Only', 'public', false);

        $this->actingAs($this->visitor)->get(route('user.teams.browse'))
            ->assertSee(route('user.teams.join-requests.store', $open))
            ->assertDontSee(route('user.teams.join-requests.store', $inviteOnly))
            ->assertSee('Invite only');
    }

    public function test_browse_hides_teams_you_are_already_on(): void
    {
        $team = $this->team('My Public Team', 'public', true);
        $team->members()->attach($this->visitor->id, ['role' => 'member']);

        $this->actingAs($this->visitor)->get(route('user.teams.browse'))->assertDontSee('My Public Team');
    }

    public function test_join_requests_need_a_public_open_team(): void
    {
        $privateOpen = $this->team('Private Open', 'private', true);
        $publicClosed = $this->team('Public Invite Only', 'public', false);
        $publicOpen = $this->team('Public Open', 'public', true);

        $this->actingAs($this->visitor)->post(route('user.teams.join-requests.store', $privateOpen))->assertForbidden();
        $this->actingAs($this->visitor)->post(route('user.teams.join-requests.store', $publicClosed))->assertForbidden();
        $this->actingAs($this->visitor)->post(route('user.teams.join-requests.store', $publicOpen))->assertRedirect();

        $this->assertSame([$publicOpen->id], TeamJoinRequest::where('user_id', $this->visitor->id)->pluck('team_id')->all());
    }

    public function test_migration_makes_teams_open_to_requests_public(): void
    {
        $open = $this->team('Was Listed', 'private', true);
        $closed = $this->team('Was Hidden', 'private', false);

        (require database_path('migrations/2026_12_08_000003_make_open_teams_public.php'))->up();

        $this->assertSame('public', $open->fresh()->type);
        $this->assertSame('private', $closed->fresh()->type);
    }
}
