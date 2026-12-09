<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription as CashierSubscription;

/**
 * Cashier's (Stripe) subscription, stored in stripe_subscriptions. Registered
 * in AppServiceProvider. Not the user's Radagile plan: that's
 * App\Models\Subscription via User::planSubscriptions().
 */
class StripeSubscription extends CashierSubscription
{
    protected $table = 'stripe_subscriptions';

    /**
     * Items link back by subscription_id (Cashier's column name); Laravel
     * would otherwise guess stripe_subscription_id from this class name.
     */
    public function items(): HasMany
    {
        return $this->hasMany(Cashier::$subscriptionItemModel, 'subscription_id');
    }
}
