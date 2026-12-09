<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Starter questions for the standard practices added in 2026_12_09_000005.
 * Five per practice, each with a 0–4 maturity rubric (tip_0 … tip_4).
 * Practices that Kanban also uses (Daily Standup, Backlog Grooming) avoid
 * sprint-specific wording. A question whose text already exists in its
 * category is skipped, so admin edits and re-runs are safe. Admins can edit
 * or deactivate these under Admin → Assessment Library → Questions.
 */
return new class extends Migration
{
    private function questions(): array
    {
        return [
            'Daily Standup' => [
                ["How focused and time-boxed is the team's daily standup?", [
                    'Standups run long, drift off topic, or are often skipped.',
                    'Standups happen but regularly overrun or turn into status reports.',
                    'Standups are mostly short and on topic.',
                    "Standups stay tight and focused on the day's work.",
                    'Standups are crisp, energising, and everyone values them.',
                ]],
                ['How well does the standup surface blockers and get them resolved?', [
                    'Blockers are rarely mentioned and linger for days.',
                    'Blockers are mentioned but nobody follows up.',
                    'Most blockers are raised and some get picked up the same day.',
                    'Blockers are raised early and someone takes ownership right away.',
                    'Blockers are swarmed quickly; few last more than a day.',
                ]],
                ["How much does the standup focus on the team's goal rather than individual updates?", [
                    "It's a round of individual status reports to a manager.",
                    'Mostly individual updates, with occasional mention of the goal.',
                    'A mix of individual updates and progress toward the goal.',
                    'Discussion centres on the goal and the work on the board.',
                    'The team walks the board together and adjusts its plan to reach the goal.',
                ]],
                ['How actively does everyone take part in the standup?', [
                    'Few people speak; many are disengaged or absent.',
                    "Participation is uneven and depends on who's running it.",
                    'Most people contribute when prompted.',
                    'Everyone contributes without prompting.',
                    'The team runs it themselves, and anyone can facilitate.',
                ]],
                ['How often does the team change its plan for the day based on what comes up in standup?', [
                    'Never; the standup changes nothing.',
                    'Rarely; adjustments happen later, if at all.',
                    'Sometimes; obvious problems lead to changes.',
                    'Often; the team re-plans when new information appears.',
                    'Always; the standup is where the team decides how to adapt the day.',
                ]],
            ],
            'Sprint Planning' => [
                ['How clear is the goal the team commits to for each sprint or iteration?', [
                    "There's no goal, just a list of tickets.",
                    'A goal exists but is vague or forgotten after planning.',
                    'Most sprints have a clear goal the team understands.',
                    'Every sprint has a clear goal that guides daily decisions.',
                    'The goal is shaped with stakeholders and drives every trade-off.',
                ]],
                ["How ready is the work when it's brought into planning?", [
                    'Items arrive unclear and are figured out mid-sprint.',
                    'Many items need major clarification during planning.',
                    'Most items are understood well enough to start.',
                    'Items are refined, with clear acceptance criteria.',
                    'Items are consistently ready, so planning focuses on how, not what.',
                ]],
                ['How realistic are the plans compared with what the team actually delivers?', [
                    'The team routinely delivers well under half of what it plans.',
                    'Plans are often missed by a wide margin.',
                    'The team delivers most of what it plans.',
                    'Plans are reliable; misses are rare and understood.',
                    'The team forecasts accurately from its own data and plans for capacity changes.',
                ]],
                ['How involved is the whole team in deciding what to take on?', [
                    'Work is assigned by someone outside the team.',
                    'A lead decides and the team is informed.',
                    "The team is consulted but doesn't fully own the decision.",
                    'The team decides together what it can commit to.',
                    'The team owns the plan and negotiates scope openly with stakeholders.',
                ]],
                ['How well does planning account for capacity, risks and dependencies?', [
                    'Time off, risks and dependencies are ignored.',
                    'They are considered only when someone remembers.',
                    'Capacity is usually considered; risks less so.',
                    'Capacity, risks and dependencies are checked at every planning.',
                    'Planning surfaces risks early and the team deliberately plans around them.',
                ]],
            ],
            'Retrospectives' => [
                ['How regularly does the team hold retrospectives?', [
                    "The team doesn't hold retrospectives.",
                    'Retrospectives happen occasionally, usually after something goes wrong.',
                    'Retrospectives follow a regular rhythm but are sometimes skipped.',
                    'Retrospectives happen reliably on a regular rhythm.',
                    'Retrospectives are a valued habit, with extra ones held when needed.',
                ]],
                ['How often do actions from retrospectives actually get done?', [
                    'Actions are rarely agreed, or never followed up.',
                    'Actions are agreed but mostly forgotten.',
                    'Some actions get done, usually the easy ones.',
                    'Most actions have an owner and are completed.',
                    'Actions are tracked, completed, and checked for whether they helped.',
                ]],
                ['How safe do people feel raising problems in retrospectives?', [
                    'People avoid raising real issues.',
                    'Only some people speak up, and cautiously.',
                    'Most issues come up, but sensitive ones are avoided.',
                    'People raise difficult topics openly and respectfully.',
                    'Candour is the norm; the team welcomes hard feedback.',
                ]],
                ['How engaging are the team\'s retrospectives?', [
                    'Same format every time, and people disengage.',
                    'Occasional changes, but they often feel like a chore.',
                    'The format varies sometimes and engagement is moderate.',
                    'Formats suit the situation and people engage fully.',
                    'Retrospectives are energising and anyone can facilitate them.',
                ]],
                ['How much do retrospectives lead to lasting improvement in how the team works?', [
                    'Nothing changes as a result.',
                    "Changes are made but don't stick.",
                    'Some improvements stick.',
                    'The team can point to clear improvements from recent retrospectives.',
                    'Continuous improvement is visible over time and measured.',
                ]],
            ],
            'Backlog Grooming' => [
                ["How well-ordered is the team's backlog?", [
                    "There's no clear order; everything seems urgent.",
                    'An order exists but is rarely updated.',
                    'The top of the backlog is mostly in priority order.',
                    'The backlog is kept in priority order and reviewed regularly.',
                    'The order reflects clear value and is agreed with stakeholders.',
                ]],
                ['How ready are the next items when the team is about to start them?', [
                    'Items are unclear when work starts.',
                    'Items often need major clarification after starting.',
                    'Most items are clear enough to start.',
                    'Upcoming items are refined, with acceptance criteria.',
                    "There's always a small buffer of ready, well-understood work.",
                ]],
                ['How regularly does the team refine its backlog?', [
                    "Refinement doesn't happen.",
                    'Refinement happens only when work runs out.',
                    'Refinement happens on a rough rhythm.',
                    'Refinement is a regular, well-run habit.',
                    'Refinement is continuous and keeps just enough work ready.',
                ]],
                ['How well are large items broken down into small, deliverable pieces?', [
                    'Work stays large and takes weeks to finish.',
                    'Items are sometimes split, but many are still too big.',
                    'Most items are small enough to finish in a few days.',
                    'Items are consistently split into small, valuable slices.',
                    'The team slices work skilfully, so value is delivered continuously.',
                ]],
                ['How involved are product owners and stakeholders in refining the backlog?', [
                    "They aren't involved; the team guesses.",
                    'They get involved only when something goes wrong.',
                    'They join refinement occasionally.',
                    'They regularly help clarify and prioritise.',
                    'The team and stakeholders shape the backlog together, continuously.',
                ]],
            ],
            'Team Collaboration' => [
                ['How openly does the team share information and progress?', [
                    'Information is siloed and people work alone.',
                    'Information is shared when someone asks.',
                    'Most information is shared; some silos remain.',
                    'The team shares information openly by default.',
                    'Work is fully visible, so anyone can pick up where another left off.',
                ]],
                ['How well does the team handle disagreement?', [
                    'Conflict is avoided or becomes personal.',
                    'Disagreements are raised but often left unresolved.',
                    'Most disagreements are worked through.',
                    'The team debates ideas openly, then commits to decisions.',
                    'Healthy debate is welcomed and makes decisions better.',
                ]],
                ['How much does the team share responsibility for finishing work?', [
                    'Everyone works only on their own tasks.',
                    'Help is given only when asked.',
                    'People help when they notice someone is stuck.',
                    'The team swarms to finish work before starting new things.',
                    'The team owns outcomes together; "my task" rarely comes up.',
                ]],
                ['How well is knowledge spread across the team?', [
                    'Key knowledge sits with one or two people.',
                    'Some sharing happens, but single points of failure remain.',
                    'Most areas are understood by more than one person.',
                    'Knowledge spreads through pairing, reviews and documentation.',
                    'Anyone can step into most areas; the team actively avoids silos.',
                ]],
                ['How much do team members trust each other?', [
                    'Trust is low; people protect themselves.',
                    'Trust exists only within small groups.',
                    'Most people trust each other.',
                    'People trust each other to deliver and to be honest.',
                    'Trust runs deep; people admit mistakes and ask for help freely.',
                ]],
            ],
        ];
    }

    public function up(): void
    {
        $categories = DB::table('question_categories')->pluck('id', 'name');
        $now = now();

        foreach ($this->questions() as $category => $questions) {
            $categoryId = $categories[$category] ?? null;
            if (! $categoryId) {
                continue;
            }

            foreach ($questions as [$text, $tips]) {
                $exists = DB::table('questions')->where('category_id', $categoryId)->where('text', $text)->exists();
                if ($exists) {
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
    }

    public function down(): void
    {
        // Only remove questions no assessment or template uses.
        foreach ($this->questions() as $questions) {
            foreach ($questions as [$text]) {
                DB::table('questions')
                    ->where('text', $text)
                    ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('assessment_questions')->whereColumn('assessment_questions.question_id', 'questions.id'))
                    ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('assessment_template_questions')->whereColumn('assessment_template_questions.question_id', 'questions.id'))
                    ->delete();
            }
        }
    }
};
