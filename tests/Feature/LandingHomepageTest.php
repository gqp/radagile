<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingHomepageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_homepage_live_setting_exists_and_is_off_by_default(): void
    {
        $this->assertDatabaseHas('settings', ['name' => 'homepage_live']);
        $this->assertFalse((bool) Setting::get('homepage_live'));
    }

    public function test_homepage_shows_coming_soon_until_switched_on(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Coming Soon')
            ->assertDontSee('Stop doing agile.');
    }

    public function test_homepage_shows_landing_page_when_live(): void
    {
        Setting::where('name', 'homepage_live')->update(['value' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Stop doing agile.')
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertSee('Create an assessment')
            ->assertSee(route('register'))
            ->assertDontSee('Coming Soon');
    }

    public function test_pricing_lists_only_active_plans(): void
    {
        Setting::where('name', 'homepage_live')->update(['value' => true]);
        Plan::where('interval', 'yearly')->update(['is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="pricing"', false)
            ->assertSee('$9.99')
            ->assertDontSee('$99.99');
    }

    public function test_pricing_section_is_hidden_without_active_plans(): void
    {
        Setting::where('name', 'homepage_live')->update(['value' => true]);
        Plan::query()->update(['is_active' => false]);

        $this->get('/')->assertOk()->assertDontSee('id="pricing"', false);
    }

    public function test_admin_can_preview_landing_page_while_it_is_off(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.homepage.preview'))
            ->assertOk()
            ->assertSee('Stop doing agile.');
    }

    public function test_guests_cannot_preview(): void
    {
        $this->get(route('admin.homepage.preview'))->assertRedirect(route('login'));
    }

    public function test_admin_can_switch_the_homepage_on_and_off(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.homepage.update'), ['homepage_live' => '1'])
            ->assertRedirect(route('admin.settings'));
        $this->assertTrue((bool) Setting::get('homepage_live'));

        $this->actingAs($admin)
            ->post(route('admin.homepage.update'), ['homepage_live' => '0'])
            ->assertRedirect(route('admin.settings'));
        $this->assertFalse((bool) Setting::get('homepage_live'));
    }

    public function test_settings_page_shows_the_toggle(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Live homepage')
            ->assertSee(route('admin.homepage.preview'));
    }
}
