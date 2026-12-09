<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the app's own subscriptions table (which plan a user is on) in step
 * with Stripe. Cashier's parent handlers keep its own tables in sync.
 *
 * - A subscription counts as paid while Stripe says active, trialing or
 *   past_due (Stripe is still retrying the card). Only when Stripe gives up
 *   (unpaid, canceled, incomplete_expired…) or deletes it does the user drop
 *   back to the Free plan, never to "no plan".
 * - A single failed invoice changes nothing: Stripe retries for days and then
 *   sends customer.subscription.updated/deleted, which we act on.
 */
class StripeWebhookController extends CashierWebhookController
{
    /** Stripe statuses that keep the paid plan. */
    private const PAID_STATUSES = ['active', 'trialing', 'past_due'];

    protected function handleCustomerSubscriptionCreated(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionCreated($payload);
        $this->syncToAppSubscription($payload['data']['object']);

        return $response;
    }

    protected function handleCustomerSubscriptionUpdated(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionUpdated($payload);
        $this->syncToAppSubscription($payload['data']['object']);

        return $response;
    }

    protected function handleCustomerSubscriptionDeleted(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionDeleted($payload);

        if ($user = User::where('stripe_id', $payload['data']['object']['customer'] ?? null)->first()) {
            $this->moveToFreePlan($user);
        }

        return $response;
    }

    protected function handleInvoicePaymentFailed(array $payload): Response
    {
        // Stripe retries the payment; the subscription stays past_due (still
        // paid) meanwhile. If retries run out, Stripe sends a subscription
        // update/delete and we downgrade then.
        $invoice = $payload['data']['object'];
        Log::info('Stripe invoice payment failed; waiting for Stripe retries', [
            'customer' => $invoice['customer'] ?? null,
            'invoice' => $invoice['id'] ?? null,
            'attempt' => $invoice['attempt_count'] ?? null,
        ]);

        return $this->successMethod();
    }

    private function syncToAppSubscription(array $stripeSubscription): void
    {
        $user = User::where('stripe_id', $stripeSubscription['customer'] ?? null)->first();
        if (! $user) {
            return;
        }

        if (! in_array($stripeSubscription['status'] ?? null, self::PAID_STATUSES, true)) {
            $this->moveToFreePlan($user);

            return;
        }

        $item = $stripeSubscription['items']['data'][0] ?? [];
        $plan = ($priceId = $item['price']['id'] ?? null)
            ? Plan::where('stripe_price_id', $priceId)->first()
            : null;
        if (! $plan) {
            Log::warning('Stripe subscription for a price no plan uses', ['price' => $priceId, 'customer' => $user->stripe_id]);

            return;
        }

        $this->putOnPlan($user, $plan, $this->periodEnd($stripeSubscription));
    }

    /**
     * When the current billing period ends. Since Stripe API 2025-03-31 this
     * lives on the subscription item; older versions had it on the subscription.
     */
    private function periodEnd(array $stripeSubscription): ?Carbon
    {
        $timestamp = $stripeSubscription['items']['data'][0]['current_period_end']
            ?? $stripeSubscription['current_period_end']
            ?? null;

        return $timestamp ? Carbon::createFromTimestamp($timestamp) : null;
    }

    private function moveToFreePlan(User $user): void
    {
        if ($free = Plan::free()) {
            $this->putOnPlan($user, $free, null);
        } else {
            Log::error('No Free plan to fall back to; deactivating subscription', ['user' => $user->id]);
            Subscription::where('user_id', $user->id)->update(['is_active' => false]);
        }
    }

    private function putOnPlan(User $user, Plan $plan, ?Carbon $endsAt): void
    {
        $subscription = Subscription::where('user_id', $user->id)->orderByDesc('is_active')->orderByDesc('id')->first();

        $attributes = ['plan_id' => $plan->id, 'is_active' => true, 'ends_at' => $endsAt];

        if ($subscription) {
            if ($subscription->plan_id !== $plan->id) {
                $attributes['starts_at'] = now();
            }
            $subscription->update($attributes);
            // One active subscription per user.
            Subscription::where('user_id', $user->id)->whereKeyNot($subscription->id)->update(['is_active' => false]);
        } else {
            Subscription::create($attributes + ['user_id' => $user->id, 'starts_at' => now()]);
        }
    }
}
