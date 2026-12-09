<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * teams.framework was a free-text column from the first version of the app.
 * Teams use team_framework_id (the team_frameworks table) instead; nothing
 * reads or writes the text column (it was empty in production). Dropping it
 * also lets the Team::framework() relation use the natural name, since a
 * column always wins over a relation with the same name.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('teams', 'framework')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->dropColumn('framework');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('teams', 'framework')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('framework')->nullable()->after('team_framework_id');
            });
        }
    }
};
