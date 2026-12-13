<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * config('cache.serializable_classes') must list every class the app puts in
 * the cache. Tests normally use the array store, which doesn't serialize, so
 * this test switches to the database store (as in production), warms every
 * cached page, then loads each page again from the cache.
 */
class CacheSerializableClassesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_everything_the_app_caches_is_allow_listed_and_reads_back(): void
    {
        $this->seed(DemoDataSeeder::class);
        Cache::setDefaultDriver('database');
        Cache::store('database')->flush();

        $admin = User::role('Admin')->firstOrFail();
        $team = Team::whereNotNull('team_framework_id')->firstOrFail();
        $assessment = Assessment::where('team_id', $team->id)->whereHas('results')->firstOrFail();

        $pages = [
            route('dashboard'),                                  // maturity + trend snapshots
            route('user.assessments.results', $assessment),      // maturity snapshot
            route('admin.users.index'),                          // roles, permissions
            route('admin.users.create'),                         // roles, permissions, plans
            route('admin.users.edit', $admin),
            route('admin.questions.index'),                      // categories, tags
            route('admin.questions.create'),
            route('admin.teams.create'),                         // team domains, frameworks
            route('admin.teams.edit', $team),
            route('admin.organizations.show', Organization::firstOrFail()), // organization maturity
        ];

        // First pass fills the cache, second pass must work from the cache.
        foreach ([1, 2] as $pass) {
            foreach ($pages as $url) {
                $this->actingAs($admin)->get($url)->assertOk();
            }
        }

        $allowed = config('cache.serializable_classes');
        $this->assertIsArray($allowed);

        $found = [];
        foreach (DB::table(config('cache.stores.database.table', 'cache'))->pluck('value') as $value) {
            preg_match_all('/(?:^|[;{])[OC]:\d+:"([^"]+)"/', $value, $m);
            $found = array_merge($found, $m[1]);
        }
        $found = array_values(array_unique($found));

        // The warm-up really cached objects (otherwise this test proves nothing)...
        $this->assertContains(Team::class, $found);
        $this->assertContains(Role::class, $found);
        // ...and every one of them is allow-listed.
        $this->assertSame([], array_values(array_diff($found, $allowed)), 'Cached classes missing from cache.serializable_classes');
    }
}
