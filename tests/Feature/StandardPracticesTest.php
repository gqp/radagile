<?php

namespace Tests\Feature;

use App\Models\QuestionCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandardPracticesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_standard_practices_exist_once_with_default_tags(): void
    {
        foreach (['Daily Standup', 'Sprint Planning', 'Retrospectives', 'Backlog Grooming', 'Team Collaboration'] as $name) {
            $this->assertSame(1, QuestionCategory::where('name', $name)->count(), "{$name} should exist exactly once");
        }

        $sprint = QuestionCategory::where('name', 'Sprint Planning')->firstOrFail();
        $this->assertContains('Scrum', $sprint->frameworks()->pluck('name')->all());
        $this->assertNotContains('KanBan', $sprint->frameworks()->pluck('name')->all());
        $this->assertTrue(QuestionCategory::where('name', 'Team Collaboration')->firstOrFail()->frameworks()->doesntExist());
    }

    public function test_every_practice_has_five_starter_questions_with_rubrics(): void
    {
        foreach (['Daily Standup', 'Sprint Planning', 'Retrospectives', 'Backlog Grooming', 'Team Collaboration', 'Code Quality & Technical Debt', 'Cross-Team Dependencies', 'Incident Response'] as $name) {
            $category = QuestionCategory::where('name', $name)->firstOrFail();
            $questions = $category->questions()->where('is_active', true)->get();

            $this->assertGreaterThanOrEqual(5, $questions->count(), "{$name} needs starter questions");
            foreach ($questions as $question) {
                $this->assertLessThanOrEqual(255, strlen($question->text));
                foreach (range(0, 4) as $i) {
                    $this->assertNotEmpty($question->{"tip_{$i}"}, "{$question->text} is missing tip_{$i}");
                }
            }
        }
    }
}
