<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CodeCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_team_framework_is_the_framework_model_not_the_old_text_column(): void
    {
        $this->assertFalse(Schema::hasColumn('teams', 'framework'));

        $framework = TeamFramework::where('name', 'KanBan')->firstOrFail();
        $team = Team::create([
            'name' => 'Relation Team',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => $framework->id,
            'owner_id' => User::role('Admin')->firstOrFail()->id,
        ]);

        $this->assertInstanceOf(TeamFramework::class, $team->fresh()->framework);
        $this->assertSame('KanBan', $team->fresh()->framework->name);
        $this->assertSame('KanBan', Team::with('framework')->findOrFail($team->id)->framework->name);
    }

    public function test_role_middleware_alias_uses_spatie(): void
    {
        Route::middleware(['web', 'auth', 'role:Admin'])->get('/_test/admin-only', fn () => 'ok');

        $admin = User::role('Admin')->firstOrFail();
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('User');

        $this->actingAs($admin)->get('/_test/admin-only')->assertOk()->assertSee('ok');
        $this->actingAs($user)->get('/_test/admin-only')->assertForbidden();
    }
}
