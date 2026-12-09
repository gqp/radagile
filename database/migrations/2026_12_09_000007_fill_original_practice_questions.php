<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Brings the original practices up to five questions each (like the standard
 * practices in 2026_12_09_000006). Includes the questions production already
 * had, so a fresh install gets the full five too; any question whose text
 * already exists in its category is skipped. The three categories are
 * created (untagged = every framework) if missing.
 */
return new class extends Migration
{
    private function questions(): array
    {
        return [
            'Code Quality & Technical Debt' => [
                // Already on production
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
                // New
                ['How much confidence do automated tests give the team when changing code?', [
                    'There are few or no automated tests; every change is risky.',
                    'Some tests exist but are flaky or rarely run.',
                    'Tests cover the main paths and run on most changes.',
                    'Tests run automatically on every change and catch most regressions.',
                    'The test suite is fast and trusted; the team changes code without fear.',
                ]],
                ['How easy is the codebase to understand and change?', [
                    'Even small changes are slow and risky.',
                    'Some areas are workable, but many are hard to change.',
                    'Most of the code is reasonably clear to the team.',
                    'The code is clean and consistent, and changes are straightforward.',
                    'The team keeps the codebase in excellent shape and refactors continuously.',
                ]],
                ['How well does the team agree on and follow coding standards?', [
                    'There are no shared standards.',
                    'Standards exist on paper but are rarely followed.',
                    'Standards are mostly followed, with some inconsistency.',
                    'Standards are followed consistently, helped by automated checks.',
                    'The team owns its standards, automates them, and improves them over time.',
                ]],
            ],
            'Cross-Team Dependencies' => [
                // Already on production
                ['How smoothly does the team coordinate with other teams?', [
                    'Cross-team work causes constant surprises and delays.',
                    'Coordination happens but is often reactive.',
                    'Most cross-team work is planned, some friction remains.',
                    'Cross-team dependencies are proactively coordinated.',
                    'Cross-team coordination is seamless and trusted by all sides.',
                ]],
                // New
                ['How early does the team spot dependencies on other teams?', [
                    'Dependencies are discovered only when work is blocked.',
                    'Some are spotted during the work, often too late.',
                    'Most are identified before work starts.',
                    'Dependencies are mapped during planning and tracked.',
                    'Dependencies are anticipated well ahead and planned with the other teams.',
                ]],
                ['How visible are dependencies between teams?', [
                    "Nobody can see what's waiting on whom.",
                    "Dependencies live in people's heads or scattered messages.",
                    'Major dependencies are written down somewhere.',
                    'Dependencies are visible on a shared board or tool.',
                    'Everyone can see cross-team dependencies and their status at a glance.',
                ]],
                ['How reliably do this team and other teams keep their commitments to each other?', [
                    'Commitments between teams are routinely missed.',
                    'Commitments are often late or changed without notice.',
                    'Most commitments are kept, with occasional surprises.',
                    'Commitments are kept, and changes are flagged early.',
                    "Teams trust each other's commitments completely.",
                ]],
                ['How much does the team work to reduce its dependencies on other teams?', [
                    'Dependencies keep growing and nobody addresses them.',
                    "The team complains about dependencies but doesn't act.",
                    'The team occasionally removes a dependency.',
                    'The team regularly looks for ways to reduce dependencies.',
                    'The team is largely self-sufficient and works to stay that way.',
                ]],
            ],
            'Incident Response' => [
                // Already on production
                ['How effectively does the team respond to production incidents?', [
                    'Incidents cause panic with no clear process.',
                    'There is a process but it is rarely followed.',
                    'The team follows the process most of the time.',
                    'Incidents are handled calmly with clear ownership.',
                    'The team runs a tight, practiced incident response with good postmortems.',
                ]],
                // New
                ['How quickly does the team find out about problems in production?', [
                    'Users usually report problems before the team notices.',
                    'Some monitoring exists, but many problems go unnoticed.',
                    'Monitoring catches most major problems.',
                    'Alerts catch problems quickly and reach the right people.',
                    'The team often spots and fixes issues before users are affected.',
                ]],
                ['How clear is ownership when an incident happens?', [
                    'Nobody knows who should respond.',
                    'Whoever notices tries to help, often several people at once.',
                    "There's an on-call person, but roles during an incident are unclear.",
                    'Clear on-call and incident roles are followed.',
                    'Roles, escalation and communication run like clockwork.',
                ]],
                ['How well does the team learn from incidents?', [
                    'Incidents are forgotten once fixed.',
                    'Incidents are discussed informally, but nothing changes.',
                    'Reviews happen for major incidents.',
                    'Blameless reviews happen, with actions that get done.',
                    'Learning from incidents is routine and prevents repeats.',
                ]],
                ['How well does the team keep stakeholders informed during an incident?', [
                    "Stakeholders hear nothing until it's over, if then.",
                    'Updates are sporadic and inconsistent.',
                    'Stakeholders get updates for major incidents.',
                    'Regular, clear updates go out through an agreed channel.',
                    'Communication is proactive and trusted, with a clear summary afterwards.',
                ]],
            ],
        ];
    }

    public function up(): void
    {
        $now = now();

        foreach ($this->questions() as $category => $questions) {
            $categoryId = DB::table('question_categories')->where('name', $category)->value('id')
                ?? DB::table('question_categories')->insertGetId(['name' => $category, 'created_at' => $now, 'updated_at' => $now]);

            foreach ($questions as [$text, $tips]) {
                if (DB::table('questions')->where('category_id', $categoryId)->where('text', $text)->exists()) {
                    continue;
                }

                DB::table('questions')->insert([
                    'text' => $text,
                    'category_id' => $categoryId,
                    'tip_0' => $tips[0],
                    'tip_1' => $tips[1],
                    'tip_2' => $tips[2],
                    'tip_3' => $tips[3],
                    'tip_4' => $tips[4],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Cache::forget('question_categories');
    }

    public function down(): void
    {
        // Leaves everything in place: some of these questions predate this
        // migration and may be used by assessments.
    }
};
