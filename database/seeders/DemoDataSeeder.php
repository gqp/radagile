<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\AssessmentEvaluator;
use App\Models\AssessmentExcludedMember;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentResponse;
use App\Models\AssessmentResult;
use App\Models\Invite;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Subscription;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\TeamInvitation;
use App\Models\TeamMemberRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rich, historical demo dataset — teams with a monthly cadence of *closed*
 * assessments stretching back several months (with real trend trajectories,
 * not random noise) so trend/analytics views have something worth showing.
 *
 * Deliberately NOT part of the default DatabaseSeeder chain — run explicitly:
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Safe to re-run: everything is looked up/created idempotently by name, and
 * historical assessments are only generated for teams that don't already
 * have them (tagged via a "[Demo]" title prefix).
 */
class DemoDataSeeder extends Seeder
{
    private const HISTORY_MONTHS = 9;

    /**
     * Demo organizations => [description, indexes into TEAM_NAMES]. The last
     * team (Design Systems) stays outside every organization, so a team
     * without one is shown too.
     */
    private const ORGANIZATIONS = [
        'Northwind Demo Co' => ['Demo organization: product and platform teams.', [0, 1, 2]],
        'Bluebird Demo Labs' => ['Demo organization: data and mobile teams.', [3, 4]],
    ];

    private const TEAM_NAMES = [
        'Platform Engineering', 'Growth Squad', 'Checkout Experience',
        'Data Platform', 'Mobile Guild', 'Design Systems',
    ];

    public function run(): void
    {
        $this->command?->info('Seeding question library...');
        $this->seedQuestionLibrary();

        $this->command?->info('Seeding demo users...');
        $users = $this->seedUsers();

        $this->command?->info('Seeding demo teams...');
        $teams = $this->seedTeams($users);

        $this->command?->info('Seeding demo organizations...');
        $this->seedOrganizations($teams, $users);

        $this->command?->info('Seeding team invitations...');
        $this->seedTeamInvitations($teams, $users);

        $this->command?->info('Seeding admin invite codes...');
        $this->seedAdminInvites($users);

        $this->command?->info('Seeding historical assessments (this is the slow part)...');
        foreach ($teams as $team) {
            $this->seedHistoricalAssessmentsForTeam($team, $users);
        }

        $this->command?->info('Seeding current draft/active assessments...');
        foreach ($teams as $team) {
            $this->seedCurrentAssessmentForTeam($team);
        }

        $this->command?->info('Done.');
    }

    /**
     * Removes everything this seeder creates, identified the same way
     * seedTeams()/seedUsers()/seedAdminInvites() tag their own rows (team
     *
     * name allowlist, "demo.*@example.com" email pattern, "DEMO"-prefixed
     * invite codes) — so it's safe to call even if the seeder was never run,
     * or run multiple times.
     *
     * Deliberately leaves the question library alone: seedQuestionLibrary()
     * adds questions into shared, globally-visible categories via
     * updateOrCreate(), and by the time someone clicks "remove demo data"
     * those questions may already be in use by real (non-demo) assessments —
     * deleting them would cascade-delete real assessments' question links.
     *
     * @return array{users: int, teams: int, invites: int} rows removed, by kind
     *
     * @throws \RuntimeException when a non-demo team is owned by a demo user
     */
    public function tearDown(): array
    {
        $blocking = self::realTeamsOwnedByDemoUsers();
        if ($blocking->isNotEmpty()) {
            throw new \RuntimeException(
                'Demo data was not removed: these teams are owned by demo accounts and would be deleted with them: '
                .$blocking->pluck('name')->implode(', ')
                .'. Give each one a real owner first (Admin → Teams → Edit).'
            );
        }

        $counts = self::status();
        unset($counts['assessments']);

        DB::transaction(function () {
            // Deleting a team cascades to its assessments, and from there to
            // assessment_questions/responses/results/evaluators/excluded_members,
            // plus team_invitations and the team_user pivot.
            self::demoOrganizations()->delete(); // teams just leave it
            self::demoTeams()->delete();

            // Deleting a user cascades to their subscriptions and any
            // remaining team_user/evaluator/response rows tied to them
            // (independent of the team cascade above, e.g. an external
            // evaluator on another team's demo assessment).
            self::demoUsers()->delete();

            self::demoInvites()->delete();
        });

        return $counts;
    }

    /**
     * How much demo data currently exists, identified exactly the way
     * tearDown() finds what to delete.
     *
     * @return array{users: int, teams: int, assessments: int, invites: int, organizations: int}
     */
    public static function status(): array
    {
        return [
            'users' => self::demoUsers()->count(),
            'teams' => self::demoTeams()->count(),
            'assessments' => Assessment::whereIn('team_id', self::demoTeams()->select('id'))->count(),
            'invites' => self::demoInvites()->count(),
            'organizations' => self::demoOrganizations()->count(),
        ];
    }

    /** Organizations owned by demo users. */
    private static function demoOrganizations()
    {
        return Organization::whereIn('owner_id', self::demoUsers()->select('id'));
    }

    /**
     * Two organizations, with people in more than one so every combination
     * shows up when you log in as them:
     *
     * - Northwind's owner (Platform Engineering's owner) is also an admin of Bluebird;
     * - Bluebird's owner (Data Platform's owner) is also a member of Northwind;
     * - a coach who owns no team is an admin of both;
     * - Design Systems' owner is a member of both, with their team outside either;
     * - every other team owner is in their own team's organization only.
     *
     * Each team's owner is in its organization (teams leave with their owner).
     * Memberships are synced, so re-running fixes data from older versions.
     */
    private function seedOrganizations($teams, $users): void
    {
        $teams = $teams->values();
        if ($teams->count() < count(self::TEAM_NAMES)) {
            return;
        }

        $organizations = [];
        $members = [];
        foreach (self::ORGANIZATIONS as $name => [$description, $teamIndexes]) {
            $inOrg = collect($teamIndexes)->map(fn ($i) => $teams[$i]);
            $owner = $inOrg->first()->owner;

            // Matched by name and demo owner, so a real organization with the same name is never touched.
            $organization = Organization::firstOrCreate(['name' => $name, 'owner_id' => $owner->id], ['description' => $description]);
            $organizations[$name] = $organization;

            // Other team owners: the first is an admin, the rest members.
            $members[$name] = $inOrg->pluck('owner')->unique('id')->reject(fn ($u) => $u->id === $owner->id)->values()
                ->mapWithKeys(fn ($u, $i) => [$u->id => ['role' => $i === 0 ? 'admin' : 'member']])->all();

            foreach ($inOrg as $team) {
                $team->update(['organization_id' => $organization->id]);
            }
        }

        [$northwind, $bluebird] = array_keys(self::ORGANIZATIONS);
        $teamOwnerIds = $teams->pluck('owner_id')->all();
        $coach = $users->values()->first(fn ($u) => ! in_array($u->id, $teamOwnerIds, true));
        $outsideOwner = $teams->last()->owner; // Design Systems: in no organization

        $members[$bluebird][$organizations[$northwind]->owner_id] = ['role' => 'admin'];
        $members[$northwind][$organizations[$bluebird]->owner_id] = ['role' => 'member'];
        foreach ([$northwind, $bluebird] as $name) {
            if ($coach) {
                $members[$name][$coach->id] = ['role' => 'admin'];
            }
            $members[$name][$outsideOwner->id] = ['role' => 'member'];
        }

        foreach ($organizations as $name => $organization) {
            $organization->members()->sync($members[$name]);
            $organization->forgetMaturity();
        }

        // Owners need a plan that allows owning an organization.
        $paid = Plan::where('interval', 'monthly')->where('is_active', true)->first();
        foreach (collect($organizations)->pluck('owner_id')->unique() as $ownerId) {
            $owner = User::find($ownerId);
            $subscription = $owner->activeSubscription();
            if ($paid && ! $owner->canCreateOrganization() && $owner->organizationsOwned()->count() > ($subscription?->plan?->max_organizations ?? 0)) {
                $subscription ? $subscription->update(['plan_id' => $paid->id])
                    : Subscription::create(['user_id' => $owner->id, 'plan_id' => $paid->id, 'starts_at' => now(), 'is_active' => true]);
            }
        }
    }

    private static function demoUsers()
    {
        return User::where('email', 'like', 'demo.%@example.com');
    }

    /**
     * Demo teams: a demo team name AND owned by a demo user, so a real team
     * that happens to share a name (e.g. "Growth Squad") is never matched.
     */
    private static function demoTeams()
    {
        return Team::whereIn('name', self::TEAM_NAMES)
            ->whereIn('owner_id', self::demoUsers()->select('id'));
    }

    /**
     * Non-demo teams owned by a demo user (e.g. an admin made a demo user the
     * owner of a real team). teams.owner_id cascades on delete, so removing
     * demo users would silently delete these too; tearDown() refuses instead.
     */
    public static function realTeamsOwnedByDemoUsers()
    {
        return Team::whereIn('owner_id', self::demoUsers()->select('id'))
            ->whereNotIn('name', self::TEAM_NAMES)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Demo invite codes are exactly "DEMO" + 6 uppercase letters/digits
     * (seedAdminInvites). Matched case-sensitively: the column's collation is
     * case-insensitive, and real codes are 10 random mixed-case characters
     * that can start with "demo"/"Demo".
     */
    private static function demoInvites()
    {
        return Invite::whereRaw("REGEXP_LIKE(code, '^DEMO[A-Z0-9]{6}$', 'c')");
    }

    // ------------------------------------------------------------------
    // Question library
    // ------------------------------------------------------------------

    private function seedQuestionLibrary(): void
    {
        $extraCategories = [
            'Code Quality & Technical Debt',
            'Cross-Team Dependencies',
            'Incident Response',
        ];

        foreach ($extraCategories as $name) {
            QuestionCategory::firstOrCreate(['name' => $name]);
        }

        // (category name) => [ [question, [tip_0..tip_4]], ... ]
        $bank = [
            'Daily Standup' => [
                ['How consistently does the team hold standup on time?', [
                    'Standups rarely happen or are constantly skipped.',
                    'Standups happen sometimes but often late or half-attended.',
                    'Standups happen most days but run long or lose focus.',
                    'Standups happen consistently, on time, and stay focused.',
                    'Standups are sharp, timeboxed, and every member comes prepared.',
                ]],
                ['How well does the team surface blockers during standup?', [
                    'Blockers go unmentioned until they cause a missed deadline.',
                    'Blockers are mentioned but rarely followed up on.',
                    'Blockers are raised and sometimes tracked to resolution.',
                    'Blockers are raised, owned, and tracked until resolved.',
                    'Blockers are raised immediately and the team swarms to unblock.',
                ]],
            ],
            'Sprint Planning' => [
                ['How accurately does the team estimate story points?', [
                    'Estimates are guesses with no shared reference.',
                    'Estimates vary wildly between team members.',
                    'Estimates are reasonably consistent but often wrong.',
                    'Estimates are usually within range of actual effort.',
                    'Estimates are reliable and continuously calibrated against velocity.',
                ]],
                ['How clear are acceptance criteria before work starts?', [
                    'Work starts with no defined acceptance criteria.',
                    'Acceptance criteria exist but are vague or incomplete.',
                    'Acceptance criteria are usually written but inconsistently detailed.',
                    'Acceptance criteria are clear and agreed before work starts.',
                    'Acceptance criteria are precise, testable, and reviewed by the whole team.',
                ]],
            ],
            'Retrospectives' => [
                ['How often do retro action items actually get done?', [
                    'Action items are written down and never revisited.',
                    'A few action items get done, most are forgotten.',
                    'About half of action items are completed by the next retro.',
                    'Most action items are completed and tracked.',
                    'Action items are owned, tracked, and consistently closed out.',
                ]],
                ['How psychologically safe does the team feel raising problems?', [
                    'People avoid raising problems for fear of blame.',
                    'Only a few vocal members raise concerns.',
                    'Most people speak up but some hesitate on sensitive topics.',
                    'The team openly raises problems without fear.',
                    'The team actively surfaces and welcomes hard conversations.',
                ]],
            ],
            'Backlog Grooming' => [
                ['How far ahead does the team groom the backlog?', [
                    'Backlog grooming happens reactively, mid-sprint.',
                    'Grooming happens just before planning, rushed.',
                    'The next sprint is usually groomed in advance.',
                    'Two sprints ahead are consistently groomed.',
                    'The backlog is continuously groomed multiple sprints ahead.',
                ]],
                ['How well are dependencies identified before work starts?', [
                    'Dependencies are discovered mid-implementation.',
                    'Dependencies are occasionally flagged, often too late.',
                    'Most dependencies are identified during grooming.',
                    'Dependencies are consistently mapped before commitment.',
                    'Dependencies are proactively tracked and coordinated cross-team.',
                ]],
            ],
            'Team Collaboration' => [
                ['How effectively does the team pair or mob on hard problems?', [
                    'Everyone works in isolation, even on hard problems.',
                    'Pairing happens rarely and only when forced.',
                    'Pairing happens occasionally on the hardest problems.',
                    'Pairing is a normal, regular part of how the team works.',
                    'The team fluidly pairs/mobs whenever it adds value, no friction.',
                ]],
                ['How well does the team share context across members?', [
                    'Knowledge is siloed in one or two people.',
                    'Some sharing happens but big gaps remain.',
                    'Most context is shared, with occasional silos.',
                    'Context is actively shared through docs and conversation.',
                    'The team has no single point of failure for knowledge.',
                ]],
            ],
            'Code Quality & Technical Debt' => [
                ['How consistently does the team address technical debt?', [
                    'Technical debt is never prioritized, only new features.',
                    'Technical debt is discussed but rarely scheduled.',
                    'Some technical debt work happens most sprints.',
                    'Technical debt is regularly planned and paid down.',
                    'Technical debt is tracked, visible, and proactively managed.',
                ]],
                ['How thorough is code review before merging?', [
                    'Code merges with little or no review.',
                    'Review happens but is often rubber-stamped.',
                    'Review catches most obvious issues.',
                    'Review is thorough and catches design-level issues too.',
                    'Review is a genuine quality gate the team trusts completely.',
                ]],
            ],
            'Cross-Team Dependencies' => [
                ['How smoothly does the team coordinate with other teams?', [
                    'Cross-team work causes constant surprises and delays.',
                    'Coordination happens but is often reactive.',
                    'Most cross-team work is planned, some friction remains.',
                    'Cross-team dependencies are proactively coordinated.',
                    'Cross-team coordination is seamless and trusted by all sides.',
                ]],
            ],
            'Incident Response' => [
                ['How effectively does the team respond to production incidents?', [
                    'Incidents cause panic with no clear process.',
                    'There is a process but it is rarely followed.',
                    'The team follows the process most of the time.',
                    'Incidents are handled calmly with clear ownership.',
                    'The team runs a tight, practiced incident response with good postmortems.',
                ]],
            ],
        ];

        foreach ($bank as $categoryName => $questions) {
            $category = QuestionCategory::where('name', $categoryName)->first();
            if (! $category) {
                continue;
            }

            foreach ($questions as [$text, $tips]) {
                Question::updateOrCreate(
                    ['category_id' => $category->id, 'text' => $text],
                    [
                        'tip_0' => $tips[0], 'tip_1' => $tips[1], 'tip_2' => $tips[2],
                        'tip_3' => $tips[3], 'tip_4' => $tips[4],
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    // ------------------------------------------------------------------
    // Users
    // ------------------------------------------------------------------

    /** @return Collection<int, User> */
    private function seedUsers()
    {
        $plans = Plan::all()->keyBy('interval');
        $firstNames = ['Ava', 'Liam', 'Noah', 'Emma', 'Mia', 'Ethan', 'Sofia', 'Lucas', 'Zoe', 'Mason', 'Ella', 'Owen', 'Grace', 'Leo', 'Nina', 'Kai', 'Ruby', 'Theo', 'Ivy', 'Max'];
        $lastNames = ['Chen', 'Patel', 'Nguyen', 'Garcia', 'Müller', 'Kowalski', 'Silva', 'Okafor', 'Andersson', 'Rossi'];

        $users = collect();
        $i = 0;
        foreach ($firstNames as $first) {
            $i++;
            $last = $lastNames[$i % count($lastNames)];
            $email = 'demo.'.Str::slug($first.'.'.$last).'@example.com';

            $user = User::firstOrCreate(['email' => $email], [
                'name' => "{$first} {$last}",
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'is_active' => true,
                'last_login_at' => now()->subDays(rand(0, 30)),
            ]);

            if (! $user->hasRole('User') && ! $user->hasRole('Admin')) {
                $user->assignRole('User');
            }

            // Spread across plans: ~50% free, ~30% monthly, ~20% yearly, a
            // few with a cancelled subscription (is_active=false) for realism.
            if (! $user->activeSubscription() && $plans->isNotEmpty()) {
                $roll = rand(1, 100);
                $plan = $roll <= 50 ? ($plans['free'] ?? $plans->first())
                    : ($roll <= 80 ? ($plans['monthly'] ?? $plans->first()) : ($plans['yearly'] ?? $plans->first()));

                Subscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'starts_at' => now()->subMonths(rand(1, self::HISTORY_MONTHS)),
                    'ends_at' => null,
                    'is_active' => $roll > 95 ? false : true, // ~5% churned
                ]);
            }

            $users->push($user);
        }

        return $users;
    }

    // ------------------------------------------------------------------
    // Teams
    // ------------------------------------------------------------------

    /** @return Collection<int, Team> */
    private function seedTeams($users)
    {
        $domainIds = TeamDomain::pluck('id')->all();
        $frameworkIds = TeamFramework::pluck('id')->all();
        $memberRoles = TeamMemberRole::allOrdered();

        $teams = collect();
        $userPool = $users->values();

        foreach (self::TEAM_NAMES as $index => $name) {
            if (empty($domainIds) || empty($frameworkIds)) {
                $this->command?->warn('No team domains/frameworks found — run the base seeders first.');
                break;
            }

            $owner = $userPool[$index % $userPool->count()];

            $team = Team::firstOrCreate(['name' => $name], [
                'description' => "Demo team: {$name}",
                // Public: 0, 2, 4. Two of them take join requests, one is invite-only.
                'type' => $index % 2 === 0 ? 'public' : 'private',
                'open_to_join_requests' => in_array($index, [0, 2], true),
                'team_domain_id' => $domainIds[array_rand($domainIds)],
                'team_framework_id' => $frameworkIds[array_rand($frameworkIds)],
                'owner_id' => $owner->id,
            ]);

            // 4-6 members per team, excluding the owner, with varied roles.
            $candidates = $userPool->reject(fn ($u) => $u->id === $owner->id)->shuffle();
            $memberCount = rand(4, 6);

            foreach ($candidates->take($memberCount) as $member) {
                if (! $team->members()->where('users.id', $member->id)->exists()) {
                    $role = $memberRoles->isNotEmpty()
                        ? $memberRoles->random()->slug
                        : 'member';
                    $team->members()->attach($member->id, ['role' => $role]);
                }
            }

            $teams->push($team->fresh());
        }

        return $teams;
    }

    // ------------------------------------------------------------------
    // Invitations
    // ------------------------------------------------------------------

    private function seedTeamInvitations($teams, $users): void
    {
        foreach ($teams as $team) {
            $nonMembers = $users->reject(
                fn ($u) => $u->id === $team->owner_id || $team->members->contains('id', $u->id)
            )->shuffle();

            // One pending, one expired, one already-declined-equivalent (just expired).
            foreach ($nonMembers->take(2) as $index => $candidate) {
                TeamInvitation::firstOrCreate([
                    'team_id' => $team->id,
                    'email' => $candidate->email,
                ], [
                    'role' => 'member',
                    'code' => Str::random(32),
                    'created_by' => $team->owner_id,
                    'expires_at' => $index === 0 ? now()->addDays(7) : now()->subDays(3),
                ]);
            }
        }
    }

    private function seedAdminInvites($users): void
    {
        $admin = User::role('Admin')->first() ?? $users->first();

        for ($i = 0; $i < 5; $i++) {
            Invite::firstOrCreate([
                'code' => 'DEMO'.strtoupper(Str::random(6)),
            ], [
                'created_by' => $admin->id,
                'max_uses' => 1,
                'times_used' => $i < 2 ? 1 : 0, // a couple already used
                'is_active' => true,
                'expires_at' => now()->addDays(30),
            ]);
        }
    }

    // ------------------------------------------------------------------
    // Historical assessments — the actual trend-data engine
    // ------------------------------------------------------------------

    /**
     * One random active question per category (skipping categories with none),
     * so demo assessments — and their radar charts — cover every category
     * instead of clustering by chance in whichever 5-6 got picked at random.
     */
    private function questionPoolAcrossCategories()
    {
        return QuestionCategory::with(['questions' => fn ($q) => $q->where('is_active', true)])
            ->get()
            ->flatMap(fn ($category) => $category->questions->shuffle()->take(1))
            ->values();
    }

    private function seedHistoricalAssessmentsForTeam(Team $team, $allUsers): void
    {
        $alreadySeeded = Assessment::where('team_id', $team->id)
            ->where('title', 'like', '[Demo]%')
            ->exists();
        if ($alreadySeeded) {
            return;
        }

        $team->load('members');
        $memberIds = $team->members->pluck('id')->push($team->owner_id)->unique()->values();
        if ($memberIds->isEmpty()) {
            return;
        }

        $questionPool = $this->questionPoolAcrossCategories();
        if ($questionPool->isEmpty()) {
            return;
        }

        // Each team gets its own trajectory: a starting average and a
        // monthly drift, so trend charts show real, varied movement —
        // some teams improving, some flat, one or two declining.
        $startAvg = round(mt_rand(100, 220) / 100, 2); // 1.00 - 2.20
        $driftRoll = rand(1, 10);
        $monthlyDrift = $driftRoll <= 6 ? round(mt_rand(8, 20) / 100, 2)   // improving (60%)
            : ($driftRoll <= 9 ? round(mt_rand(-3, 3) / 100, 2)            // flat (30%)
            : round(mt_rand(-15, -5) / 100, 2));                          // declining (10%)

        // External evaluator candidates: users not on this team at all.
        $externalCandidates = $allUsers->reject(
            fn ($u) => $u->id === $team->owner_id || $memberIds->contains($u->id)
        )->shuffle();

        for ($monthsAgo = self::HISTORY_MONTHS; $monthsAgo >= 1; $monthsAgo--) {
            $periodDate = now()->copy()->subMonths($monthsAgo)->startOfMonth()->addDays(rand(1, 5));
            $target = max(0.3, min(3.9, $startAvg + ($monthlyDrift * (self::HISTORY_MONTHS - $monthsAgo))));

            $assessment = Assessment::create([
                'team_id' => $team->id,
                'created_by' => $team->owner_id,
                'title' => '[Demo] '.$periodDate->format('F Y').' Maturity Check',
                'description' => 'Monthly team maturity check-in.',
                'status' => 'closed',
            ]);
            $assessment->forceFill(['created_at' => $periodDate, 'updated_at' => $periodDate])->saveQuietly();

            $order = 0;
            foreach ($questionPool as $question) {
                AssessmentQuestion::create([
                    'assessment_id' => $assessment->id,
                    'question_id' => $question->id,
                    'order' => ++$order,
                ])->forceFill(['created_at' => $periodDate, 'updated_at' => $periodDate])->saveQuietly();
            }

            // Occasionally exclude one member from this particular run (e.g. PTO).
            if ($memberIds->count() > 2 && rand(1, 5) === 1) {
                AssessmentExcludedMember::create([
                    'assessment_id' => $assessment->id,
                    'user_id' => $memberIds->random(),
                ]);
            }
            $excludedId = $assessment->excludedMembers->pluck('user_id')->first();

            $responseRows = [];
            $resultRows = [];

            foreach ($memberIds as $userId) {
                if ($userId === $excludedId) {
                    continue;
                }

                $scores = [];
                foreach ($questionPool as $question) {
                    $score = max(0, min(4, (int) round($target + (mt_rand(-60, 60) / 100))));
                    $scores[] = $score;
                    $responseRows[] = [
                        'assessment_id' => $assessment->id,
                        'user_id' => $userId,
                        'question_id' => $question->id,
                        'score' => $score,
                        'comment' => null,
                        'respondent_type' => 'member',
                        'created_at' => $periodDate,
                        'updated_at' => $periodDate,
                    ];
                }
                $resultRows[] = [
                    'assessment_id' => $assessment->id,
                    'user_id' => $userId,
                    'overall_score' => round(array_sum($scores) / count($scores), 2),
                    'respondent_type' => 'member',
                    'created_at' => $periodDate,
                    'updated_at' => $periodDate,
                ];
            }

            // Roughly a third of historical assessments also had an external
            // evaluator who actually completed it.
            if (rand(1, 3) === 1 && $externalCandidates->isNotEmpty()) {
                $evaluator = $externalCandidates->first();
                AssessmentEvaluator::create([
                    'assessment_id' => $assessment->id,
                    'user_id' => $evaluator->id,
                    'invited_by' => $team->owner_id,
                    'status' => 'accepted',
                ])->forceFill(['created_at' => $periodDate, 'updated_at' => $periodDate])->saveQuietly();

                $scores = [];
                foreach ($questionPool as $question) {
                    $score = max(0, min(4, (int) round($target + (mt_rand(-60, 60) / 100))));
                    $scores[] = $score;
                    $responseRows[] = [
                        'assessment_id' => $assessment->id,
                        'user_id' => $evaluator->id,
                        'question_id' => $question->id,
                        'score' => $score,
                        'comment' => null,
                        'respondent_type' => 'external',
                        'created_at' => $periodDate,
                        'updated_at' => $periodDate,
                    ];
                }
                $resultRows[] = [
                    'assessment_id' => $assessment->id,
                    'user_id' => $evaluator->id,
                    'overall_score' => round(array_sum($scores) / count($scores), 2),
                    'respondent_type' => 'external',
                    'created_at' => $periodDate,
                    'updated_at' => $periodDate,
                ];
            }

            if (! empty($responseRows)) {
                DB::table('assessment_responses')->insert($responseRows);
            }
            if (! empty($resultRows)) {
                DB::table('assessment_results')->insert($resultRows);
            }
        }
    }

    private function seedCurrentAssessmentForTeam(Team $team): void
    {
        $alreadyHasCurrent = Assessment::where('team_id', $team->id)
            ->where('title', 'like', '[Demo] Current%')
            ->exists();
        if ($alreadyHasCurrent) {
            return;
        }

        $questionPool = $this->questionPoolAcrossCategories();
        if ($questionPool->isEmpty()) {
            return;
        }

        // One currently-active assessment (partially completed) and one draft,
        // so the app looks like an in-progress tool, not just a history archive.
        $active = Assessment::create([
            'team_id' => $team->id,
            'created_by' => $team->owner_id,
            'title' => '[Demo] Current Quarter Check-In',
            'description' => 'This quarter\'s in-progress maturity check.',
            'status' => 'active',
        ]);

        $order = 0;
        foreach ($questionPool as $question) {
            AssessmentQuestion::create([
                'assessment_id' => $active->id,
                'question_id' => $question->id,
                'order' => ++$order,
            ]);
        }

        $team->load('members');
        $memberIds = $team->members->pluck('id')->shuffle();
        // About half the team has completed it so far — realistic in-progress state.
        foreach ($memberIds->take((int) ceil($memberIds->count() / 2)) as $userId) {
            $scores = [];
            foreach ($questionPool as $question) {
                $score = rand(0, 4);
                $scores[] = $score;
                AssessmentResponse::create([
                    'assessment_id' => $active->id,
                    'user_id' => $userId,
                    'question_id' => $question->id,
                    'score' => $score,
                    'respondent_type' => 'member',
                ]);
            }
            AssessmentResult::create([
                'assessment_id' => $active->id,
                'user_id' => $userId,
                'overall_score' => round(array_sum($scores) / count($scores), 2),
                'respondent_type' => 'member',
            ]);
        }

        Assessment::create([
            'team_id' => $team->id,
            'created_by' => $team->owner_id,
            'title' => '[Demo] Next Quarter Planning Draft',
            'description' => 'Draft — not yet published.',
            'status' => 'draft',
        ]);
    }
}
