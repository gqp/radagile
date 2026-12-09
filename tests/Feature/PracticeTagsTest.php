<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentTemplate;
use App\Models\AssessmentTemplateQuestion;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use App\Services\AssessmentContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticeTagsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::role('Admin')->firstOrFail();
    }

    private function category(string $name): QuestionCategory
    {
        return QuestionCategory::where('name', $name)->firstOrFail();
    }

    private function team(string $framework): Team
    {
        return Team::create([
            'name' => "{$framework} team",
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => TeamFramework::where('name', $framework)->firstOrFail()->id,
            'owner_id' => $this->admin->id,
        ]);
    }

    private function practiceNames(Team $team): array
    {
        return $team->fresh()->practices()->pluck('name')->all();
    }

    public function test_framework_defaults_come_from_the_tags(): void
    {
        $scrum = $this->practiceNames($this->team('Scrum'));
        $kanban = $this->practiceNames($this->team('KanBan'));

        foreach (['Daily Standup', 'Sprint Planning', 'Retrospectives', 'Backlog Grooming', 'Team Collaboration'] as $name) {
            $this->assertContains($name, $scrum);
        }

        $this->assertContains('Daily Standup', $kanban);
        $this->assertContains('Backlog Grooming', $kanban);
        $this->assertContains('Team Collaboration', $kanban, 'Untagged practices apply to every framework');
        $this->assertNotContains('Sprint Planning', $kanban);
        $this->assertNotContains('Retrospectives', $kanban);
    }

    public function test_a_team_can_add_a_practice_its_framework_does_not_call_for(): void
    {
        $kanbanId = TeamFramework::where('name', 'KanBan')->value('id');
        $defaults = QuestionCategory::defaultForFramework($kanbanId)->pluck('id')->all();

        $this->actingAs($this->admin)->post(route('user.teams.store'), [
            'name' => 'Kanban with retros',
            'type' => 'private',
            'team_domain_id' => TeamDomain::firstOrFail()->id,
            'team_framework_id' => $kanbanId,
            'practices' => [...$defaults, $this->category('Retrospectives')->id],
        ])->assertRedirect();

        $team = Team::where('name', 'Kanban with retros')->firstOrFail();
        $this->assertContains('Retrospectives', $this->practiceNames($team));
        $this->assertFalse($team->followsFrameworkPractices());
    }

    public function test_choosing_exactly_the_defaults_keeps_following_the_framework(): void
    {
        $team = $this->team('Scrum');
        $team->syncPractices(QuestionCategory::defaultForFramework($team->team_framework_id)->pluck('id')->all());

        $this->assertTrue($team->followsFrameworkPractices());
    }

    public function test_admin_tags_a_category_with_frameworks(): void
    {
        $category = $this->category('Team Collaboration');
        $xp = TeamFramework::where('name', 'XP (Extreme Programming)')->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.question-categories.update', $category->id), [
            'name' => $category->name,
            'frameworks' => [$xp->id],
        ])->assertRedirect(route('admin.question-categories.index'));

        $this->assertSame([$xp->id], $category->frameworks()->pluck('team_frameworks.id')->all());
        $this->assertNotContains('Team Collaboration', $this->practiceNames($this->team('KanBan')));

        QuestionCategory::create(['name' => 'Flow Metrics']); // untagged

        $this->actingAs($this->admin)->get(route('admin.question-categories.index'))
            ->assertOk()
            ->assertSee('XP (Extreme Programming)')
            ->assertSee('All frameworks');
    }

    public function test_team_forms_show_the_practices_picker(): void
    {
        $this->actingAs($this->admin)->get(route('user.teams.create'))
            ->assertOk()->assertSee('name="practices[]"', false);

        $team = $this->team('KanBan');
        $this->actingAs($this->admin)->get(route('admin.teams.edit', $team->id))
            ->assertOk()->assertSee('name="practices[]"', false);
    }

    public function test_draft_assessments_only_offer_the_teams_practices(): void
    {
        $team = $this->team('KanBan');
        $sprint = Question::create(['text' => 'How well does sprint planning go?', 'category_id' => $this->category('Sprint Planning')->id, 'is_active' => true]);
        $standup = Question::create(['text' => 'How useful is your daily standup?', 'category_id' => $this->category('Daily Standup')->id, 'is_active' => true]);
        $assessment = Assessment::create(['team_id' => $team->id, 'created_by' => $this->admin->id, 'title' => 'Q1', 'status' => 'draft']);

        $this->actingAs($this->admin)->get(route('user.assessments.show', $assessment))
            ->assertOk()
            ->assertSee($standup->text)
            ->assertDontSee($sprint->text);

        $this->actingAs($this->admin)
            ->post(route('user.assessments.questions.add', $assessment), ['question_ids' => [$sprint->id]])
            ->assertSessionHasErrors('question_ids.0');
    }

    public function test_templates_leave_out_questions_for_practices_the_team_does_not_do(): void
    {
        $team = $this->team('KanBan');
        $sprint = Question::create(['text' => 'Sprint goal clarity', 'category_id' => $this->category('Sprint Planning')->id, 'is_active' => true]);
        $standup = Question::create(['text' => 'Standup focus', 'category_id' => $this->category('Daily Standup')->id, 'is_active' => true]);
        $template = AssessmentTemplate::create(['title' => 'Mixed', 'is_public' => true, 'created_by' => $this->admin->id]);
        foreach ([$sprint, $standup] as $i => $q) {
            AssessmentTemplateQuestion::create(['assessment_template_id' => $template->id, 'question_id' => $q->id, 'order' => $i + 1]);
        }

        $this->actingAs($this->admin)->post(route('user.assessments.store'), [
            'team_id' => $team->id,
            'title' => 'From template',
            'template_id' => $template->id,
        ])->assertRedirect()->assertSessionHas('success', fn ($m) => str_contains($m, '1 question for practices'));

        $assessment = Assessment::where('title', 'From template')->firstOrFail();
        $this->assertSame([$standup->id], $assessment->questions()->pluck('question_id')->all());
    }

    public function test_ai_context_lists_the_teams_practices(): void
    {
        $context = app(AssessmentContextBuilder::class)->build($this->team('Shape Up'));

        $this->assertNotContains('Daily Standup', $context['team']['practices']);
        $this->assertContains('Team Collaboration', $context['team']['practices']);
    }
}
