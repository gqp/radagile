<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_seeded_admin_can_open_admin_pages(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->can('access-admin-panel'));

        $this->actingAs($admin)->get(route('admin.settings'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    }

    public function test_seeded_user_cannot_open_admin_pages(): void
    {
        $user = User::role('User')->firstOrFail();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('admin.settings'))->assertForbidden();
    }
}
