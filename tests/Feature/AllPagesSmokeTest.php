<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentTemplate;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\TeamMemberRole;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Loads every GET page (with demo data) as a guest, an outsider, a team
 * member, the team owner and an admin. No page may error, and only admins
 * may open /admin pages. Routes needing params we can't fill are skipped.
 */
class AllPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_no_page_errors_and_admin_pages_are_admin_only(): void
    {
        Mail::fake();
        $this->seed(DemoDataSeeder::class);

        $admin = User::role('Admin')->firstOrFail();
        $team = Team::whereHas('members')->whereHas('assessments')->firstOrFail();
        $owner = $team->owner;
        $member = $team->members()->where('users.id', '!=', $owner->id)->firstOrFail();
        $outsider = User::where('email', 'like', 'demo.%')->whereNotIn('id', $team->members()->pluck('users.id')->push($owner->id))->firstOrFail();

        $closed = Assessment::where('team_id', $team->id)->where('status', 'closed')->first();
        $any = $closed ?? Assessment::where('team_id', $team->id)->first();

        $params = [
            'team' => $team->id, 'assessment' => $any->id, 'user' => $member->id, 'member' => $member->id,
            'id' => $team->id, 'plan' => Plan::first()->id, 'subscription' => Subscription::first()?->id ?? 1,
            'question' => Question::first()->id, 'question_category' => QuestionCategory::first()->id,
            'tag' => Tag::first()?->id ?? 1, 'role' => Role::first()->id,
            'team_domain' => TeamDomain::first()->id, 'team_framework' => TeamFramework::first()->id,
            'team_member_role' => TeamMemberRole::first()->id, 'code' => 'NOPE', 'token' => 'x', 'requestId' => 'x',
            'hash' => 'x', 'assessmentTemplate' => AssessmentTemplate::first()?->id ?? 1,
            'invitation' => 1, 'payment' => 'x', 'joinRequest' => 1,
        ];

        $skip = ['logout', 'stripe', 'billing/checkout', 'billing/portal', 'email/verify/', 'password/reset/', '_ignition', 'sanctum', 'up', 'storage', 'export', 'csv', 'download', 'ai/generate-batch', 'team/invitation/accept', 'access-feature', 'check-free-tier', 'user/subscribe'];
        $out = [];
        $problems = [];

        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods())) {
                continue;
            }
            $uri = $route->uri();
            foreach ($skip as $s) {
                if (str_contains($uri, $s)) {
                    continue 2;
                }
            }

            $missing = false;
            $path = preg_replace_callback('/\{(\w+)\??\}/', function ($m) use ($params, &$missing) {
                if (! isset($params[$m[1]])) {
                    $missing = $m[1];

                    return 'x';
                }

                return $params[$m[1]];
            }, $uri);
            if ($missing) {
                $out[] = "SKIP(param {$missing}) /{$uri}";

                continue;
            }

            foreach (['guest' => null, 'outsider' => $outsider, 'member' => $member, 'owner' => $owner, 'admin' => $admin] as $who => $user) {
                $this->app['auth']->forgetGuards();
                $res = $user ? $this->actingAs($user)->get('/'.$path) : $this->get('/'.$path);
                $code = $res->getStatusCode();
                $loc = $res->headers->get('Location');
                $out[] = sprintf('%-8s %3d %-60s %s', $who, $code, '/'.$path, $code >= 300 && $code < 400 ? '-> '.parse_url($loc, PHP_URL_PATH) : '');
                if ($code >= 500) {
                    $problems[] = "{$who} got {$code} on /{$path}";
                }
                if ($who !== 'admin' && $code === 200 && str_starts_with($path, 'admin')) {
                    $problems[] = "{$who} could open /{$path}";
                }
            }
        }

        $this->assertGreaterThan(200, count($out), 'crawl visited pages');
        $this->assertSame([], $problems, implode("\n", $problems));
    }
}
