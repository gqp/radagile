<?php

namespace App\Models;

use Laravel\Cashier\SubscriptionItem as CashierSubscriptionItem;

/**
 * Cashier's subscription item, stored in stripe_subscription_items
 * (the app's own `subscriptions` table is the user's Radagile plan).
 */
class StripeSubscriptionItem extends CashierSubscriptionItem
{
    protected $table = 'stripe_subscription_items';
}
