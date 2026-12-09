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
}
