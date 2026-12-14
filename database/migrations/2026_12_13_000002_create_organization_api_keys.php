<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reporting API keys, one organization each, read-only. Only a SHA-256
 * hash of the key is stored; the key itself is shown once when created.
 * Adds the "api-access" plan feature (on for every existing plan): the
 * organization owner's plan must include it for keys to work.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('prefix', 16); // shown so people can tell keys apart
            $table->char('token_hash', 64)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        foreach (DB::table('plans')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features ?? '[]', true) ?: [];
            if (! in_array('api-access', $features, true)) {
                $features[] = 'api-access';
                DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode(array_values($features))]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_api_keys');
    }
};
