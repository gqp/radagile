<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * stripe_subscriptions was created with a polymorphic billable_type/billable_id,
 * but Cashier 16 links subscriptions to users with a plain user_id
 * (Billable::subscriptions() is hasMany(..., 'user_id')), so every Stripe
 * subscription query and webhook failed. Match Cashier's own schema.
 *
 * The table has never held rows (no Stripe checkout has completed); any
 * User rows are carried over just in case.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Cashier 16 also records metered-billing fields on items.
        Schema::table('stripe_subscription_items', function (Blueprint $table) {
            if (! Schema::hasColumn('stripe_subscription_items', 'meter_id')) {
                $table->string('meter_id')->nullable()->after('stripe_price');
            }
            if (! Schema::hasColumn('stripe_subscription_items', 'meter_event_name')) {
                $table->string('meter_event_name')->nullable()->after('quantity');
            }
        });

        if (! Schema::hasColumn('stripe_subscriptions', 'billable_id')) {
            return;
        }

        Schema::table('stripe_subscriptions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id');
        });

        DB::table('stripe_subscriptions')
            ->where('billable_type', 'App\\Models\\User')
            ->update(['user_id' => DB::raw('billable_id')]);

        Schema::table('stripe_subscriptions', function (Blueprint $table) {
            $table->dropIndex(['billable_id', 'billable_type']);
            $table->dropMorphs('billable');
            $table->index(['user_id', 'stripe_status']);
        });
    }

    public function down(): void
    {
        // Not reversible without losing the user link; Cashier 16 needs user_id.
    }
};
