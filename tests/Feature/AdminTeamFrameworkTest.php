<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * teams.team_framework_id is NOT NULL, so the admin forms must require a
 * framework instead of letting the database reject the save (500).
 */
class AdminTeamFrameworkTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDeprecationHandling();
        $this->admin = User::role('Admin')->firstOrFail();
    }

    private function team(): Team
    {
        return Team::create([
            'name' => 'Framework Team',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::where('name', 'Scrum')->firstOrFail()->id,
            'owner_id' => $this->admin->id,
        ]);
    }

    public function test_creating_a_team_requires_a_framework(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.teams.store'), [
                'name' => 'No Framework',
                'type' => 'private',
                'team_domain_id' => TeamDomain::firstOrFail()->id,
                'owner_id' => $this->admin->id,
            ])
            ->assertSessionHasErrors('team_framework');

        $this->assertDatabaseMissing('teams', ['name' => 'No Framework']);
    }

    public function test_admin_creates_a_team_with_a_framework(): void
    {
        $kanban = TeamFramework::where('name', 'KanBan')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.teams.store'), [
                'name' => 'With Framework',
                'type' => 'private',
                'team_framework' => $kanban->id,
                'team_domain_id' => TeamDomain::firstOrFail()->id,
                'owner_id' => $this->admin->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teams', ['name' => 'With Framework', 'team_framework_id' => $kanban->id]);
    }

    public function test_editing_a_team_cannot_clear_its_framework(): void
    {
        $team = $this->team();

        $this->actingAs($this->admin)->get(route('admin.teams.edit', $team))
            ->assertOk()
            ->assertDontSee('>None<', false);

        $this->actingAs($this->admin)
            ->put(route('admin.teams.update', $team), [
                'name' => $team->name,
                'team_domain_id' => $team->team_domain_id,
                'team_framework_id' => '',
            ])
            ->assertSessionHasErrors('team_framework_id');

        $this->assertSame($team->team_framework_id, $team->fresh()->team_framework_id);
    }
}
