<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamsListTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_lists_teams_with_their_domain_and_framework(): void
    {
        // Turn PHP deprecations (e.g. ucfirst(null)) into test failures.
        $this->withoutDeprecationHandling();

        $admin = User::role('Admin')->firstOrFail();
        $domain = TeamDomain::where('name', 'marketing')->firstOrFail();
        $framework = TeamFramework::where('name', 'KanBan')->firstOrFail();

        Team::create([
            'name' => 'Listed Team',
            'description' => 'A team for the list test',
            'team_domain_id' => $domain->id,
            'team_framework_id' => $framework->id,
            'owner_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teams.index'))
            ->assertOk()
            ->assertSee('Listed Team')
            ->assertSee('Marketing')
            ->assertSee('KanBan')
            ->assertDontSee('<th>Privacy</th>', false); // old column; the footer's Privacy link is fine
    }
}
