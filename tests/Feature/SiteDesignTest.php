<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteDesignTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_legal_pages_render_with_links_to_each_other(): void
    {
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee(route('legal.terms'));

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Terms of Service')
            ->assertSee(route('legal.privacy'));
    }

    public function test_register_links_to_terms_and_privacy(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('legal.terms'))
            ->assertSee(route('legal.privacy'));
    }

    public function test_about_page_shows_while_homepage_is_off(): void
    {
        $this->get(route('about'))->assertOk()->assertSee('About Radagile');
    }

    public function test_about_redirects_to_homepage_section_once_live(): void
    {
        Setting::where('name', 'homepage_live')->update(['value' => true]);

        $this->get(route('about'))->assertRedirect(url('/').'#about');
        $this->get('/')->assertOk()->assertSee('id="about"', false);
    }

    public function test_public_nav_only_links_to_sections_when_homepage_is_live(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee(url('/').'#how');

        Setting::where('name', 'homepage_live')->update(['value' => true]);

        $this->get(route('login'))->assertOk()->assertSee(url('/').'#how');
    }

    public function test_app_pages_use_the_new_frame_without_adminlte(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="appSidebar"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertDontSee('adminlte')
            ->assertDontSee('jquery');
    }

    public function test_missing_pages_use_the_branded_error_page(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Go to the homepage')
            ->assertSee('radagile-mark-color.svg');
    }

    public function test_legal_pages_use_the_configured_details_and_skip_an_empty_address(): void
    {
        config(['legal.company' => 'Pat Example', 'legal.governing_law' => 'the State of Arizona, USA', 'legal.mailing_address' => '']);

        $this->get(route('legal.terms'))->assertOk()
            ->assertSee('operated by Pat Example')
            ->assertSee('governed by the laws of the State of Arizona, USA')
            ->assertSee('organization')
            ->assertDontSee('[Mailing address]')
            ->assertDontSee('Pat Example<br>', false);

        $this->get(route('legal.privacy'))->assertOk()
            ->assertSee("can't see individual people's answers or comments", false)
            ->assertSee('never people')
            ->assertDontSee('[Company legal name]');

        config(['legal.mailing_address' => 'PO Box 1, Mesa, AZ']);
        $this->get(route('legal.privacy'))->assertSee('Pat Example<br>PO Box 1, Mesa, AZ', false);
    }
}
