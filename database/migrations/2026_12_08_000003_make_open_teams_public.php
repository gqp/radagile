<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Browse Teams now lists public teams only (it used to list teams open to
 * join requests). Teams that were open to join requests were already listed
 * there for everyone, so make them public to keep them on Browse.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('teams')
            ->where('open_to_join_requests', true)
            ->where('type', 'private')
            ->update(['type' => 'public']);
    }

    /**
     * No-op: we can't tell which public teams were made public here.
     */
    public function down(): void
    {
    }
};
