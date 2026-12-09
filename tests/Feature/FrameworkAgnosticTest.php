<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrameworkAgnosticTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_common_frameworks_are_available(): void
    {
        $names = TeamFramework::pluck('name');

        foreach (['Scrum', 'KanBan', 'Scrumban', 'SAFe', 'XP (Extreme Programming)', 'LeSS', 'Shape Up', 'Hybrid / Other'] as $name) {
            $this->assertTrue($names->contains($name), "Missing framework: {$name}");
        }
    }

    public function test_ai_question_generator_offers_the_admin_managed_frameworks(): void
    {
        config(['services.anthropic.api_key' => 'test-key']); // AI panel only shows with a key
        TeamFramework::create(['name' => 'Nexus']);
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.questions.create'))
            ->assertOk()
            ->assertSee('<option value="Nexus">Nexus</option>', false)
            ->assertSee('<option value="LeSS">LeSS</option>', false);
    }

    public function test_team_forms_offer_every_framework(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('user.teams.create'))
            ->assertOk()
            ->assertSee('Scrumban')
            ->assertSee('Hybrid / Other');
    }

    public function test_homepage_copy_is_framework_agnostic(): void
    {
        Setting::where('name', 'homepage_live')->update(['value' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Any agile framework')
            ->assertDontSee('Scrum or Kanban');
    }
}
