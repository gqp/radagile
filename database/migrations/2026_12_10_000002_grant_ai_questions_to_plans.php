<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * AI tools are now chosen per plan (plan feature "ai-<feature>", see
 * App\Services\Ai\Ai::planFeatureKey). Every existing plan keeps question
 * drafting, so nothing changes until an admin unticks it.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            if (! in_array('ai-questions', $features, true)) {
                $features[] = 'ai-questions';
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($features))]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values(array_diff($features, ['ai-questions'])))]);
        }
    }
};
