<?php

namespace App\Services;

use App\Models\Plan;
use Laravel\Cashier\Cashier;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

/**
 * Pushes a Radagile plan to Stripe so admins never create products or prices
 * in the Stripe Dashboard.
 *
 * - Paid recurring plans (monthly/yearly) get a Stripe product plus a
 *   recurring price; the price id is saved on the plan (checkout and the
 *   webhook use it).
 * - Stripe prices can't be edited: when the amount, currency or interval
 *   changes, a new price is created and the old one archived. Existing
 *   subscribers stay on the price they bought until they change plan.
 * - Inactive plans have their price archived (product kept); reactivating
 *   unarchives it.
 * - Free and lifetime plans aren't sold through Stripe and are skipped.
 * - Stripe ids are tied to test or live mode (the key in .env). If the mode
 *   changed since the last sync, fresh product/price ids are created.
 */
class StripePlanSync
{
    public const SYNCED = 'synced';

    public const SKIPPED = 'skipped';

    public const NOT_CONFIGURED = 'not_configured';

    private const INTERVALS = ['monthly' => 'month', 'yearly' => 'year'];

    public function __construct(private ?StripeClient $stripe = null) {}

    public static function configured(): bool
    {
        return filled(config('cashier.secret'));
    }

    /** Whether the configured key is a live-mode key. */
    public static function liveMode(): bool
    {
        return str_contains((string) config('cashier.secret'), '_live_');
    }

    public static function sellable(Plan $plan): bool
    {
        return isset(self::INTERVALS[$plan->interval]) && (float) $plan->price > 0;
    }

    /**
     * @return string one of SYNCED, SKIPPED, NOT_CONFIGURED
     *
     * @throws ApiErrorException
     */
    public function sync(Plan $plan): string
    {
        if (! self::sellable($plan)) {
            return self::SKIPPED;
        }
        if (! $this->stripe && ! self::configured()) {
            return self::NOT_CONFIGURED;
        }

        $stripe = $this->stripe ??= Cashier::stripe();
        $live = self::liveMode();

        // Ids from the other mode (test vs live) don't exist here: start fresh.
        if ($plan->stripe_livemode !== null && $plan->stripe_livemode !== $live) {
            $plan->forceFill(['stripe_product_id' => null, 'stripe_price_id' => null]);
        }

        $productData = [
            'name' => 'Radagile '.preg_replace('/\s*Plan$/i', '', $plan->name),
            'description' => $plan->description ?: null,
            'metadata' => ['plan_id' => (string) $plan->id],
        ];

        if ($plan->stripe_product_id) {
            $stripe->products->update($plan->stripe_product_id, $productData + ['active' => true]);
            $productId = $plan->stripe_product_id;
        } else {
            $productId = $stripe->products->create($productData)->id;
        }

        $priceId = $this->ensurePrice($stripe, $plan, $productId);

        $plan->forceFill([
            'stripe_product_id' => $productId,
            'stripe_price_id' => $priceId,
            'stripe_livemode' => $live,
        ])->save();

        return self::SYNCED;
    }

    private function ensurePrice(StripeClient $stripe, Plan $plan, string $productId): string
    {
        $amount = (int) round(((float) $plan->price) * 100);
        $currency = strtolower(config('cashier.currency', 'usd'));
        $interval = self::INTERVALS[$plan->interval];

        if ($plan->stripe_price_id) {
            $current = $stripe->prices->retrieve($plan->stripe_price_id);

            $unchanged = (int) $current->unit_amount === $amount
                && strtolower($current->currency) === $currency
                && ($current->recurring->interval ?? null) === $interval
                && $current->product === $productId;

            if ($unchanged) {
                if ((bool) $current->active !== (bool) $plan->is_active) {
                    $stripe->prices->update($current->id, ['active' => (bool) $plan->is_active]);
                }

                return $current->id;
            }

            // Prices are immutable: retire the old one, create a replacement.
            $stripe->prices->update($current->id, ['active' => false]);
        }

        return $stripe->prices->create([
            'product' => $productId,
            'unit_amount' => $amount,
            'currency' => $currency,
            'recurring' => ['interval' => $interval],
            'active' => (bool) $plan->is_active,
            'nickname' => $plan->name,
            'metadata' => ['plan_id' => (string) $plan->id],
        ])->id;
    }

    /**
     * A deleted plan: archive its price and product so nobody can buy it.
     * Existing Stripe subscriptions are untouched.
     */
    public function archive(Plan $plan): void
    {
        if (! $plan->stripe_product_id && ! $plan->stripe_price_id) {
            return;
        }
        if (! $this->stripe && ! self::configured()) {
            return;
        }
        $stripe = $this->stripe ??= Cashier::stripe();

        if ($plan->stripe_price_id) {
            $stripe->prices->update($plan->stripe_price_id, ['active' => false]);
        }
        if ($plan->stripe_product_id) {
            $stripe->products->update($plan->stripe_product_id, ['active' => false]);
        }
    }

    /** Stripe Dashboard link for the plan's product, in the right mode. */
    public static function dashboardUrl(Plan $plan): ?string
    {
        if (! $plan->stripe_product_id) {
            return null;
        }

        return 'https://dashboard.stripe.com/'.($plan->stripe_livemode ? '' : 'test/').'products/'.$plan->stripe_product_id;
    }
}
