<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Creates the admin account (email from ADMIN_EMAIL in .env, default
     * admin@example.com). Roles and permissions come from
     * PermissionSeeder, which must run first. Sample users come only from
     * DemoDataSeeder.
     */
    public function run()
    {
        $admin = User::firstOrCreate([
            'email' => config('app.admin_email'),
        ], [
            'name' => config('app.admin_name'),
            'password' => bcrypt('password'), // Make sure to change this in production
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('Admin');
    }
}
