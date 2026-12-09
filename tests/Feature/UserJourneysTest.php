<?php

namespace Tests\Feature;

use App\Mail\AssessmentTemplatePublishRequestRejected;
use App\Mail\NewUserNotification;
use App\Mail\TeamInviteNotification;
use App\Mail\TeamJoinRequestRejected;
use App\Mail\TeamJoinRequestSubmitted;
use App\Mail\TeamRegistrationInvite;
use App\Models\Assessment;
use App\Models\AssessmentTemplate;
use App\Models\AssessmentTemplatePublishRequest;
use App\Models\NotifyMe;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Tag;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\TeamInvitation;
use App\Models\TeamJoinRequest;
use App\Models\TeamMemberRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * End-to-end journeys through the real HTTP endpoints: sign-up, teams,
 * invites, join requests, assessments (create, take, close, results),
 * templates, profile, notify-me, admin CRUD, and every email rendering.
 * Each step is recorded so one failure doesn't hide the rest.
 */
class UserJourneysTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private array $log = [];

    private function step(string $name, callable $fn): void
    {
        try {
            $note = $fn();
            $this->log[] = "PASS  {$name}".($note ? "  ({$note})" : '');
        } catch (\Throwable $e) {
            $this->log[] = "FAIL  {$name}\n        ".str_replace("\n", "\n        ", substr($e->getMessage(), 0, 600));
        }
        $this->app['auth']->forgetGuards();
    }

    private function ok($res, string $what = ''): string
    {
        $code = $res->getStatusCode();
        if ($code >= 400) {
            throw new \RuntimeException("HTTP {$code} {$what}: ".substr(strip_tags($res->getContent()), 0, 300));
        }
        $errors = session('errors');
        if ($errors && $errors->any()) {
            throw new \RuntimeException('Validation errors: '.json_encode($errors->getBag('default')->toArray()));
        }
        if ($err = session('error')) {
            throw new \RuntimeException('Flash error: '.$err);
        }

        return (string) (session('success') ?? session('message') ?? session('info') ?? "HTTP {$code}");
    }

    public function test_main_user_journeys_work_end_to_end(): void
    {
        Mail::fake();
        Setting::where('name', 'invite_only')->update(['value' => false]);
        $admin = User::role('Admin')->firstOrFail();
        $pw = 'Str0ng!Passw0rd';

        // ---------- Accounts ----------
        $this->step('Guest registers (invite-only off) and gets the Free plan', function () use ($pw) {
            $r = $this->post('/register', ['name' => 'Olive Owner', 'email' => 'olive@example.test', 'password' => $pw, 'password_confirmation' => $pw]);
            $this->ok($r, 'register');
            $u = User::where('email', 'olive@example.test')->firstOrFail();
            if (! $u->activeSubscription()?->plan) {
                throw new \RuntimeException('no plan after registration');
            }

            return 'plan: '.$u->activeSubscription()->plan->name;
        });
        $owner = User::where('email', 'olive@example.test')->first();
        $owner?->forceFill(['email_verified_at' => now(), 'is_active' => true])->save();

        $this->step('Registration with invite-only ON requires an invite code', function () use ($pw) {
            Setting::where('name', 'invite_only')->update(['value' => true]);
            $r = $this->post('/register', ['name' => 'No Code', 'email' => 'nocode@example.test', 'password' => $pw, 'password_confirmation' => $pw]);
            Setting::where('name', 'invite_only')->update(['value' => false]);
            if (User::where('email', 'nocode@example.test')->exists()) {
                throw new \RuntimeException('registered without a code');
            }

            return 'HTTP '.$r->getStatusCode();
        });

        $mk = function (string $name, string $email) use ($pw) {
            $u = User::factory()->create(['name' => $name, 'email' => $email, 'is_active' => true, 'password' => bcrypt($pw)]);
            $u->assignRole('User');
            Subscription::create(['user_id' => $u->id, 'plan_id' => Plan::free()->id, 'starts_at' => now(), 'is_active' => true]);

            return $u;
        };
        $mia = $mk('Mia Member', 'mia@example.test');
        $joe = $mk('Joe Joiner', 'joe@example.test');

        $this->step('Login with email and password', function () use ($pw) {
            $r = $this->post('/login', ['email' => 'mia@example.test', 'password' => $pw]);
            if (! auth()->check()) {
                throw new \RuntimeException('not logged in, HTTP '.$r->getStatusCode());
            }

            return 'redirect '.parse_url($r->headers->get('Location'), PHP_URL_PATH);
        });

        $this->step('Forgot password sends a reset email', function () {
            Mail::fake();
            Notification::fake();
            $r = $this->post('/password/email', ['email' => 'mia@example.test']);
            $this->ok($r, 'password email');
            Notification::assertSentTo(User::where('email', 'mia@example.test')->first(), ResetPassword::class);

            return 'reset notification sent';
        });

        // ---------- Teams ----------
        $this->step('Owner creates a team (Scrum, public, open to join requests)', function () use ($owner) {
            $r = $this->actingAs($owner)->post(route('user.teams.store'), [
                'name' => 'Audit Squad', 'description' => 'audit', 'type' => 'public',
                'team_domain_id' => TeamDomain::first()->id, 'team_framework_id' => TeamFramework::where('name', 'Scrum')->value('id'),
            ]);
            $this->ok($r, 'team store');
            $t = Team::where('name', 'Audit Squad')->firstOrFail();
            $t->update(['open_to_join_requests' => true]);

            return 'practices: '.$t->practices()->count();
        });
        $team = Team::where('name', 'Audit Squad')->first();

        $this->step('Owner edits the team', function () use ($owner, $team) {
            return $this->ok($this->actingAs($owner)->put(route('user.teams.update', $team->id), [
                'name' => 'Audit Squad', 'description' => 'edited', 'type' => 'public',
                'team_domain_id' => $team->team_domain_id, 'team_framework_id' => $team->team_framework_id, 'open_to_join_requests' => 1,
            ]), 'team update');
        });

        $this->step('Owner invites a registered user (batch invite) → email queued', function () use ($owner, $team, $mia) {
            $r = $this->actingAs($owner)->post(route('user.teams.members.batch', $team->id), ['members' => [['id' => $mia->id, 'role' => 'member']], 'expires_in' => 7]);
            $note = $this->ok($r, 'batch invite');
            Mail::assertQueued(TeamInviteNotification::class);

            return $note;
        });

        $this->step('Invited user sees the invite on My Teams and accepts', function () use ($mia, $team) {
            $inv = TeamInvitation::where('team_id', $team->id)->where('email', $mia->email)->firstOrFail();
            $this->actingAs($mia)->get(route('user.teams.index'))->assertOk()->assertSee('Audit Squad');
            $this->ok($this->actingAs($mia)->get(route('user.teams.invite.show', $inv->code)), 'invite link');
            $note = $this->ok($this->actingAs($mia)->post(route('user.teams.invite.accept', $inv->code)), 'accept');
            if (! $team->members()->where('users.id', $mia->id)->exists()) {
                throw new \RuntimeException('not a member after accept');
            }

            return $note;
        });

        $this->step('Owner invites a new person by email → registration invite queued', function () use ($owner, $team) {
            $note = $this->ok($this->actingAs($owner)->post(route('user.teams.members.invite', $team->id), ['email' => 'newbie@example.test', 'role' => 'member', 'expires_in' => 7]), 'email invite');
            Mail::assertQueued(TeamRegistrationInvite::class);

            return $note;
        });

        $this->step('Owner changes a member role', function () use ($owner, $team, $mia) {
            return $this->ok($this->actingAs($owner)->patch(route('user.teams.members.update-role', [$team->id, $mia->id]), ['role' => 'lead']), 'role');
        });

        $this->step('Browse lists the public team; outsider requests to join', function () use ($joe, $team) {
            $this->actingAs($joe)->get(route('user.teams.browse'))->assertOk()->assertSee('Audit Squad');
            $note = $this->ok($this->actingAs($joe)->post(route('user.teams.join-requests.store', $team->id), ['message' => 'let me in']), 'join request');
            Mail::assertQueued(TeamJoinRequestSubmitted::class);

            return $note;
        });

        $this->step('Owner approves the join request', function () use ($owner, $team, $joe) {
            $jr = TeamJoinRequest::where('team_id', $team->id)->where('user_id', $joe->id)->firstOrFail();
            $note = $this->ok($this->actingAs($owner)->post(route('user.join-requests.approve', $jr->id)), 'approve');
            if (! $team->members()->where('users.id', $joe->id)->exists()) {
                throw new \RuntimeException('not added');
            }

            return $note;
        });

        // ---------- Assessments ----------
        $this->step('Owner creates an assessment from scratch', function () use ($owner, $team) {
            return $this->ok($this->actingAs($owner)->post(route('user.assessments.store'), ['team_id' => $team->id, 'title' => 'Audit Q1']), 'assessment store');
        });
        $a = Assessment::where('title', 'Audit Q1')->first();

        $this->step('Draft page lists library questions for the team practices', function () use ($owner, $a) {
            $res = $this->actingAs($owner)->get(route('user.assessments.show', $a))->assertOk();

            return 'questions offered: '.substr_count($res->getContent(), 'class="library-item ');
        });

        $this->step('Owner adds 3 questions, includes all members, publishes', function () use ($owner, $a) {
            $ids = Question::active()->whereIn('category_id', $a->team->practiceIds())->limit(3)->pluck('id')->all();
            $this->ok($this->actingAs($owner)->post(route('user.assessments.questions.add', $a), ['question_ids' => $ids]), 'add questions');

            return $this->ok($this->actingAs($owner)->post(route('user.assessments.publish', $a)), 'publish');
        });

        $this->step('Members take the assessment (0–4 scores)', function () use ($a, $mia, $joe, $owner) {
            $qids = $a->questions()->pluck('question_id');
            foreach ([$mia, $joe, $owner] as $i => $u) {
                $this->actingAs($u)->get(route('user.assessments.take', $a))->assertOk();
                $this->ok($this->actingAs($u)->post(route('user.assessments.responses.store', $a), ['responses' => $qids->mapWithKeys(fn ($q) => [$q => ($i + 2) % 5])->all()]), 'respond '.$u->name);
            }

            return 'results rows: '.$a->results()->count();
        });

        $this->step('Results are hidden until closed', function () use ($a, $mia) {
            $code = $this->actingAs($mia)->get(route('user.assessments.results', $a))->getStatusCode();
            if ($code === 200) {
                throw new \RuntimeException('results visible before close');
            }

            return "HTTP {$code} before close";
        });

        $this->step('Owner closes the assessment; results page renders for owner and member', function () use ($a, $owner, $mia) {
            $this->ok($this->actingAs($owner)->post(route('user.assessments.close', $a)), 'close');
            $this->actingAs($owner)->get(route('user.assessments.results', $a))->assertOk();
            $this->actingAs($mia)->get(route('user.assessments.results', $a))->assertOk();

            return 'ok';
        });

        $this->step('Team page and dashboards show maturity after a closed assessment', function () use ($owner, $team, $admin) {
            $this->actingAs($owner)->get(route('user.teams.show', $team->id))->assertOk();
            $this->actingAs($owner)->get(route('dashboard'))->assertOk();
            $this->actingAs($admin)->get(route('admin.team-maturity.index'))->assertOk()->assertSee('Audit Squad');

            return 'ok';
        });

        $this->step('Save as team template; request it be public; admin approves', function () use ($a, $owner, $admin) {
            $this->ok($this->actingAs($owner)->post(route('user.assessments.save-as-template', $a), ['title' => 'Audit template']), 'save template');
            $tpl = AssessmentTemplate::where('source_assessment_id', $a->id)->firstOrFail();
            $this->ok($this->actingAs($owner)->post(route('user.assessment-templates.request-public', $tpl->id), ['message' => 'pls']), 'request public');
            $pr = AssessmentTemplatePublishRequest::where('assessment_template_id', $tpl->id)->firstOrFail();
            $this->ok($this->actingAs($admin)->post(route('admin.assessment-template-publish-requests.approve', $pr->id)), 'approve');

            return 'public: '.var_export($tpl->fresh()->is_public, true);
        });

        $this->step('Owner creates a new assessment from that template', function () use ($owner, $team) {
            $tpl = AssessmentTemplate::where('is_public', true)->latest('id')->firstOrFail();
            $note = $this->ok($this->actingAs($owner)->post(route('user.assessments.store'), ['team_id' => $team->id, 'title' => 'From tpl', 'template_id' => $tpl->id]), 'store from template');

            return $note.' / questions: '.Assessment::where('title', 'From tpl')->first()->questions()->count();
        });

        $this->step('Owner invites an external evaluator to an assessment', function () use ($owner) {
            $b = Assessment::where('title', 'From tpl')->firstOrFail();
            $outsider = User::factory()->create(['is_active' => true]);
            $outsider->assignRole('User');

            return $this->ok($this->actingAs($owner)->post(route('user.assessments.evaluators.invite', $b), ['user_ids' => [$outsider->id]]), 'evaluator');
        });

        $this->step('Owner deletes a draft assessment', function () use ($owner) {
            $b = Assessment::where('title', 'From tpl')->firstOrFail();

            return $this->ok($this->actingAs($owner)->delete(route('user.assessments.destroy', $b)), 'delete');
        });

        $this->step('Owner removes a member', function () use ($owner, $team, $joe) {
            return $this->ok($this->actingAs($owner)->delete(route('user.teams.members.remove', [$team->id, $joe->id])), 'remove');
        });

        // ---------- Profile ----------
        $this->step('User changes their name', function () use ($mia) {
            return $this->ok($this->actingAs($mia)->put(route('user.updateName'), ['name' => 'Mia M.']), 'name');
        });

        $this->step('Profile page password form posts to the user route (not admin-only)', function () use ($mia) {
            $html = $this->actingAs($mia)->get(route('user.profile'))->assertOk()->getContent();
            if (! str_contains($html, route('user.updatePassword'))) {
                throw new \RuntimeException('password form does not post to user.updatePassword');
            }
            if (str_contains($html, route('admin.updatePassword'))) {
                throw new \RuntimeException('password form posts to the admin route');
            }

            return 'ok';
        });

        $this->step('User changes their password', function () use ($mia, $pw) {
            $note = $this->ok($this->actingAs($mia)->put(route('user.updatePassword'), [
                'current_password' => $pw, 'password' => 'N3w!Passw0rdX', 'password_confirmation' => 'N3w!Passw0rdX',
            ]), 'password');
            if (! \Hash::check('N3w!Passw0rdX', $mia->fresh()->password)) {
                throw new \RuntimeException('password not changed');
            }

            return $note;
        });

        $this->step('Changing your email requires verifying the new address', function () use ($joe) {
            Notification::fake();
            $r = $this->actingAs($joe)->put(route('user.updateProfile'), ['name' => $joe->name, 'email' => 'joe.new@example.test']);
            if (! str_contains((string) $r->headers->get('Location'), 'email/verify')) {
                throw new \RuntimeException('not sent to verify, HTTP '.$r->getStatusCode());
            }
            if ($joe->fresh()->hasVerifiedEmail()) {
                throw new \RuntimeException('new email still marked verified');
            }
            Notification::assertSentTo($joe->fresh(), VerifyEmail::class);

            return 'verification sent';
        });

        $this->step('AI generation is hidden without an Anthropic key', function () use ($admin) {
            config(['services.anthropic.api_key' => null]);
            if (\App\Services\Ai\Ai::allowed($admin, 'questions')) {
                throw new \RuntimeException('AI offered without a key');
            }
            $this->actingAs($admin)->get(route('admin.questions.create'))->assertOk()->assertDontSee('Generate with AI');
            config(['services.anthropic.api_key' => 'test-key']);
            $this->actingAs($admin)->get(route('admin.questions.create'))->assertOk()->assertSee('Generate with AI');

            return 'ok';
        });

        // ---------- Coming soon / notify ----------
        $this->step('Visitor signs up for "Notify me"; admin sends them an invite', function () use ($admin) {
            $this->ok($this->post('/notify-me', ['name' => 'Nora', 'email' => 'nora@example.test']), 'notify');
            $n = NotifyMe::where('email', 'nora@example.test')->firstOrFail();

            return $this->ok($this->actingAs($admin)->post(route('admin.notify.send-invite', $n->id), ['max_uses' => 1]), 'send invite');
        });

        // ---------- Admin CRUD ----------
        $crud = [
            ['Tag', 'admin.tags', ['name' => 'Audit tag', 'description' => 'x'], ['name' => 'Audit tag 2']],
            ['Team domain', 'admin.team-domains', ['name' => 'audit-domain'], ['name' => 'audit-domain-2']],
            ['Framework', 'admin.team-frameworks', ['name' => 'Audit FW'], ['name' => 'Audit FW 2']],
            ['Member role', 'admin.team-member-roles', ['name' => 'Coach', 'slug' => 'coach', 'permissions' => ['view-results']], ['name' => 'Coach 2', 'permissions' => ['view-results']]],
            ['Category', 'admin.question-categories', ['name' => 'Audit Cat'], ['name' => 'Audit Cat 2']],
        ];
        $models = ['Tag' => Tag::class, 'Team domain' => TeamDomain::class, 'Framework' => TeamFramework::class, 'Member role' => TeamMemberRole::class, 'Category' => QuestionCategory::class];
        foreach ($crud as [$label, $route, $create, $update]) {
            $this->step("Admin creates, edits and deletes a {$label}", function () use ($admin, $route, $create, $update, $models, $label) {
                $this->ok($this->actingAs($admin)->post(route("{$route}.store"), $create), 'create');
                $m = $models[$label]::where('name', $create['name'])->firstOrFail();
                $this->actingAs($admin)->get(route("{$route}.edit", $m->id))->assertOk();
                $this->ok($this->actingAs($admin)->put(route("{$route}.update", $m->id), $update), 'update');
                $this->ok($this->actingAs($admin)->delete(route("{$route}.destroy", $m->id)), 'delete');

                return 'ok';
            });
        }

        $this->step('Admin creates a question with rubric', function () use ($admin) {
            return $this->ok($this->actingAs($admin)->post(route('admin.questions.store'), [
                'text' => 'Audit question?', 'category_id' => QuestionCategory::first()->id,
                'tip_0' => 'a', 'tip_1' => 'b', 'tip_2' => 'c', 'tip_3' => 'd', 'tip_4' => 'e', 'is_active' => 1,
            ]), 'question');
        });

        $this->step('Admin creates a user (with a plan) and toggles them inactive', function () use ($admin) {
            $this->ok($this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Ada Admin-made', 'email' => 'ada@example.test', 'role' => 'User', 'subscription' => Plan::free()->id]), 'user store');
            $u = User::where('email', 'ada@example.test')->firstOrFail();

            return $this->ok($this->actingAs($admin)->patch(route('admin.users.toggle-active', $u->id)), 'toggle');
        });

        $this->step('Inactive user is blocked from the app', function () {
            $u = User::where('email', 'ada@example.test')->firstOrFail();
            $code = $this->actingAs($u)->get(route('dashboard'))->getStatusCode();
            if ($code === 200) {
                throw new \RuntimeException('inactive user reached dashboard');
            }

            return "HTTP {$code}";
        });

        $this->step('Admin creates a site invite code (invite-only signups)', function () use ($admin) {
            return $this->ok($this->actingAs($admin)->post(route('admin.invites.create'), ['email' => ['code@example.test'], 'max_uses' => 1]), 'invite');
        });

        $this->step('Admin creates a role with permissions', function () use ($admin) {
            return $this->ok($this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'Auditor', 'permissions' => []]), 'role');
        });

        $this->step('Admin toggles the live homepage', function () use ($admin) {
            return $this->ok($this->actingAs($admin)->post(route('admin.homepage.update'), ['homepage_live' => 1]), 'homepage');
        });

        $this->step('Every email queued during these journeys renders', function () {
            $rendered = [];
            $all = collect(glob(app_path('Mail/*.php')))->map(fn ($p) => 'App\\Mail\\'.basename($p, '.php'))
                ->flatMap(fn ($c) => Mail::queued($c)->merge(Mail::sent($c)));
            foreach ($all as $mailable) {
                $html = $mailable->render();
                if (strlen($html) < 200) {
                    throw new \RuntimeException(get_class($mailable).' rendered almost nothing');
                }
                $rendered[class_basename($mailable)] = true;
            }

            return implode(', ', array_keys($rendered));
        });

        $this->step('Verify-email, reset-password, welcome and rejection emails render', function () use ($mia, $team, $joe) {
            $out = [];
            $out[] = strlen((new VerifyEmail)->toMail($mia)->render());
            $out[] = strlen((new ResetPassword('tok'))->toMail($mia)->render());
            $out[] = strlen((new NewUserNotification('Temp!Pass1', false))->toMail($mia)->render());
            $jr = TeamJoinRequest::create(['team_id' => $team->id, 'user_id' => $joe->id, 'status' => 'rejected']);
            $out[] = strlen((new TeamJoinRequestRejected($jr))->render());
            $pr = AssessmentTemplatePublishRequest::firstOrFail();
            $out[] = strlen((new AssessmentTemplatePublishRequestRejected($pr))->render());
            foreach ($out as $len) {
                if ($len < 200) {
                    throw new \RuntimeException('an email rendered almost nothing: '.json_encode($out));
                }
            }

            return 'bytes: '.implode('/', $out);
        });

        $failures = array_filter($this->log, fn ($l) => str_starts_with($l, 'FAIL'));
        $this->assertSame([], array_values($failures), implode("\n", $this->log));
    }
}
