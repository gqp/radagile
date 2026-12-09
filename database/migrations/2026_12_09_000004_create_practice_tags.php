<?php

use App\Support\PracticeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Framework-agnostic practices.
 *
 * - question_category_team_framework: which frameworks a category (practice)
 *   is a default for. A category with no frameworks applies to every
 *   framework.
 * - question_category_team: a team's own choice of practices, when it
 *   differs from its framework's defaults (e.g. a Kanban team that runs
 *   retros anyway). No rows = the team follows its framework's defaults.
 *
 * Adds the default tags for the original categories (App\Support\PracticeDefaults).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_category_team_framework', function (Blueprint $table) {
            $table->foreignId('question_category_id')->constrained('question_categories')->cascadeOnDelete();
            $table->foreignId('team_framework_id')->constrained('team_frameworks')->cascadeOnDelete();
            $table->primary(['question_category_id', 'team_framework_id'], 'qc_tf_primary');
        });

        Schema::create('question_category_team', function (Blueprint $table) {
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('question_category_id')->constrained('question_categories')->cascadeOnDelete();
            $table->primary(['team_id', 'question_category_id']);
        });

        PracticeDefaults::apply();
    }

    public function down(): void
    {
        Schema::dropIfExists('question_category_team');
        Schema::dropIfExists('question_category_team_framework');
        Cache::forget('question_categories');
    }
};
