<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Explain this question for my team" (App\Services\Ai\QuestionExplainer).
 * Explanations are shared: one per question + team framework + team domain,
 * so the first team pays (a fraction of a cent) and similar teams reuse it
 * free. Regenerated when the question is edited after it was written.
 * Adds the feature switch (on) and the "ai-explain" tool to every plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_explanations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_framework_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('team_domain_id')->nullable()->constrained()->nullOnDelete();
            $table->json('content');
            $table->string('model', 60);
            $table->timestamps();

            $table->index(['question_id', 'team_framework_id', 'team_domain_id'], 'ai_expl_lookup');
        });

        $now = now();
        DB::table('settings')->insertOrIgnore([
            ['name' => 'ai_feature_explain', 'value' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            if (! in_array('ai-explain', $features, true)) {
                $features[] = 'ai-explain';
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($features))]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_explanations');
        DB::table('settings')->where('name', 'ai_feature_explain')->delete();
        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values(array_diff($features, ['ai-explain'])))]);
        }
    }
};
