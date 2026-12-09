<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plans are created in Radagile and pushed to Stripe (App\Services\StripePlanSync):
 * stripe_product_id is the plan's Stripe product, stripe_livemode records
 * whether its Stripe IDs belong to live or test mode, so switching API keys
 * creates fresh ones instead of pointing at the other mode's IDs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('stripe_product_id')->nullable()->after('stripe_price_id');
            $table->boolean('stripe_livemode')->nullable()->after('stripe_product_id');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['stripe_product_id', 'stripe_livemode']);
        });
    }
};
