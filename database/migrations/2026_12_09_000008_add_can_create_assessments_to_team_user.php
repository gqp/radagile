<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who can create assessments for a team: the owner always; other members
 * only if the owner ticks "Can create assessments" for them
 * (team_user.can_create_assessments). This replaces the team role
 * permission "manage-assessments": members whose role had it keep the
 * ability (backfilled here), and the permission is removed from roles so
 * there's one switch, not two.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_user', function (Blueprint $table) {
            $table->boolean('can_create_assessments')->default(false)->after('role');
        });

        $roles = DB::table('team_member_roles')->get(['id', 'slug', 'permissions']);

        $creatorSlugs = $roles
            ->filter(fn ($r) => in_array('manage-assessments', json_decode($r->permissions ?? '[]', true) ?: [], true))
            ->pluck('slug');

        if ($creatorSlugs->isNotEmpty()) {
            DB::table('team_user')->whereIn('role', $creatorSlugs)->update(['can_create_assessments' => true]);
        }

        foreach ($roles as $role) {
            $permissions = json_decode($role->permissions ?? '[]', true) ?: [];
            if (in_array('manage-assessments', $permissions, true)) {
                DB::table('team_member_roles')->where('id', $role->id)->update([
                    'permissions' => json_encode(array_values(array_diff($permissions, ['manage-assessments']))),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('team_user', function (Blueprint $table) {
            $table->dropColumn('can_create_assessments');
        });
    }
};
