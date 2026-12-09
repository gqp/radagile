<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Http\Middleware\VerifyWebhookSignature;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private User $user;

    private Plan $monthly;

    private Plan $free;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyWebhookSignature::class);

        $this->free = Plan::free();
        $this->monthly = Plan::where('interval', 'monthly')->firstOrFail();
        $this->monthly->update(['stripe_price_id' => 'price_monthly_test']);

        $this->user = User::factory()->create(['is_active' => true, 'stripe_id' => 'cus_test123']);
        $this->user->assignRole('User');
        Subscription::create(['user_id' => $this->user->id, 'plan_id' => $this->free->id, 'starts_at' => now(), 'is_active' => true]);
    }

    private function stripeSubscription(string $status, int $periodEnd, bool $legacyPeriodField = false): array
    {
        $item = [
            'id' => 'si_test',
            'object' => 'subscription_item',
            'price' => ['id' => 'price_monthly_test', 'product' => 'prod_test'],
            'quantity' => 1,
        ];
        $subscription = [
            'id' => 'sub_test',
            'object' => 'subscription',
            'customer' => 'cus_test123',
            'status' => $status,
            'items' => ['data' => [$item]],
            'metadata' => ['type' => 'default', 'name' => 'default'],
            'trial_end' => null,
            'cancel_at_period_end' => false,
            'cancel_at' => null,
            'ended_at' => null,
        ];

        // Stripe API 2025-03-31+ puts the period end on the item; older on the subscription.
        if ($legacyPeriodField) {
            $subscription['current_period_end'] = $periodEnd;
        } else {
            $subscription['items']['data'][0]['current_period_end'] = $periodEnd;
        }

        return $subscription;
    }

    private function event(string $type, array $object)
    {
        return $this->postJson('/stripe/webhook', ['id' => 'evt_test', 'type' => $type, 'data' => ['object' => $object]]);
    }

    private function current(): Subscription
    {
        return $this->user->fresh()->activeSubscription();
    }

    public function test_new_paid_subscription_moves_user_to_the_plan_with_its_renewal_date(): void
    {
        $periodEnd = now()->addMonth()->startOfSecond()->timestamp;

        $this->event('customer.subscription.created', $this->stripeSubscription('active', $periodEnd))->assertOk();

        $this->assertSame($this->monthly->id, $this->current()->plan_id);
        // subscriptions.ends_at is a DATE column, so compare the day.
        $this->assertSame(Carbon::createFromTimestamp($periodEnd)->toDateString(), $this->current()->ends_at?->toDateString(), 'Renewal date read from the subscription item');
        $this->assertSame(1, Subscription::where('user_id', $this->user->id)->where('is_active', true)->count());
    }

    public function test_renewal_date_is_also_read_from_older_api_versions(): void
    {
        $periodEnd = now()->addMonth()->startOfSecond()->timestamp;

        $this->event('customer.subscription.updated', $this->stripeSubscription('active', $periodEnd, legacyPeriodField: true))->assertOk();

        $this->assertSame(Carbon::createFromTimestamp($periodEnd)->toDateString(), $this->current()->ends_at?->toDateString());
    }

    public function test_a_failed_payment_does_not_remove_the_paid_plan(): void
    {
        $this->event('customer.subscription.created', $this->stripeSubscription('active', now()->addMonth()->timestamp));

        $this->event('invoice.payment_failed', ['id' => 'in_test', 'customer' => 'cus_test123', 'attempt_count' => 1])->assertOk();
        $this->assertSame($this->monthly->id, $this->current()->plan_id);

        // While Stripe retries, the subscription is past_due: still paid.
        $this->event('customer.subscription.updated', $this->stripeSubscription('past_due', now()->addMonth()->timestamp))->assertOk();
        $this->assertSame($this->monthly->id, $this->current()->plan_id);
    }

    public function test_when_stripe_gives_up_the_user_drops_to_free_not_to_no_plan(): void
    {
        $this->event('customer.subscription.created', $this->stripeSubscription('active', now()->addMonth()->timestamp));

        $this->event('customer.subscription.updated', $this->stripeSubscription('unpaid', now()->addMonth()->timestamp))->assertOk();

        $this->assertSame($this->free->id, $this->current()->plan_id);
        $this->assertNull($this->current()->ends_at);
    }

    public function test_cancelling_moves_the_user_back_to_the_free_plan(): void
    {
        $this->event('customer.subscription.created', $this->stripeSubscription('active', now()->addMonth()->timestamp));

        $this->event('customer.subscription.deleted', $this->stripeSubscription('canceled', now()->timestamp))->assertOk();

        $this->assertNotNull($this->current(), 'User still has an active subscription');
        $this->assertSame($this->free->id, $this->current()->plan_id);
        $this->assertTrue($this->user->fresh()->canCreateTeam());
    }

    public function test_pages_showing_a_users_plan_still_render(): void
    {
        $admin = User::role('Admin')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($this->free->name);
        $this->actingAs($admin)->get(route('admin.users.edit', $this->user->id))->assertOk();
        $this->actingAs($this->user)->get(route('billing.index'))->assertOk();
    }
}
