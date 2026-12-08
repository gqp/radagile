<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The team member roles were only ever created by TeamMemberRoleSeeder, and
 * seeders don't run in production, so production had none: role pickers
 * were empty and adding members failed validation. This puts the defaults
 * in every database. Roles that already exist (by slug) are left untouched,
 * so admin edits survive, and "member" only becomes the default role if no
 * role is the default yet. Values match TeamMemberRoleSeeder.
 */
return new class extends Migration
{
    private const ROLES = [
        [
            'name' => 'Team Lead',
            'slug' => 'lead',
            'is_default' => false,
            'sort_order' => 1,
            'permissions' => ['take-assessments', 'view-results', 'view-results-detail', 'export-results', 'invite-members', 'manage-assessments'],
        ],
        [
            'name' => 'Team Member',
            'slug' => 'member',
            'is_default' => true,
            'sort_order' => 2,
            'permissions' => ['take-assessments', 'view-results', 'view-results-detail'],
        ],
        [
            'name' => 'Observer',
            'slug' => 'observer',
            'is_default' => false,
            'sort_order' => 3,
            'permissions' => ['view-results'],
        ],
    ];

    public function up(): void
    {
        $hasDefault = DB::table('team_member_roles')->where('is_default', true)->exists();
        $now = now();

        foreach (self::ROLES as $role) {
            DB::table('team_member_roles')->insertOrIgnore([
                'name' => $role['name'],
                'slug' => $role['slug'],
                'is_default' => $role['is_default'] && ! $hasDefault,
                'sort_order' => $role['sort_order'],
                'permissions' => json_encode($role['permissions']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * No-op: memberships reference these roles by slug, so removing them
     * would break existing teams.
     */
    public function down(): void
    {
    }
};
