<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "What should we work on next?" on the results page
 * (App\Services\Ai\ResultsFeedback). Results don't change after an
 * assessment closes, so feedback is generated once per assessment and
 * shown to the whole team free afterwards. Adds the feature switch (on)
 * and the "ai-feedback" tool to every plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('content');
            $table->string('model', 60);
            $table->timestamps();
        });

        $now = now();
        DB::table('settings')->insertOrIgnore([
            ['name' => 'ai_feature_feedback', 'value' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            if (! in_array('ai-feedback', $features, true)) {
                $features[] = 'ai-feedback';
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($features))]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_feedback');
        DB::table('settings')->where('name', 'ai_feature_feedback')->delete();
        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values(array_diff($features, ['ai-feedback'])))]);
        }
    }
};
