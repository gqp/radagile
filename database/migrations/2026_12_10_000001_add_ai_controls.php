<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AI assistant controls (App\Services\Ai\Ai):
 * - ai_usages: one row per AI call (tokens, estimated cost), used for
 *   monthly limits and the admin usage summary.
 * - plans.ai_monthly_limit: AI uses per user per month on that plan
 *   (null = unlimited, 0 = none). Starts at 25 for the free plan, 200 for paid.
 * - settings ai_enabled (master switch) and ai_feature_questions
 *   (question drafting). Both on; AI still stays hidden until an
 *   Anthropic key is configured.
 * - The old "ai-question-generation" plan feature is replaced by the limit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            $table->string('feature', 40);
            $table->string('model', 60);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cache_read_tokens')->default(0);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->string('status', 20)->default('success');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('ai_monthly_limit')->nullable()->after('max_members');
        });

        DB::table('plans')->where('interval', 'free')->update(['ai_monthly_limit' => 25]);
        DB::table('plans')->where('interval', '!=', 'free')->update(['ai_monthly_limit' => 200]);

        foreach (DB::table('plans')->whereNotNull('features')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features, true) ?: [];
            if (in_array('ai-question-generation', $features, true)) {
                DB::table('plans')->where('id', $plan->id)->update([
                    'features' => json_encode(array_values(array_diff($features, ['ai-question-generation']))),
                ]);
            }
        }

        $now = now();
        DB::table('settings')->insertOrIgnore([
            ['name' => 'ai_enabled', 'value' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'ai_feature_questions', 'value' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usages');
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn('ai_monthly_limit'));
        DB::table('settings')->whereIn('name', ['ai_enabled', 'ai_feature_questions'])->delete();
    }
};
