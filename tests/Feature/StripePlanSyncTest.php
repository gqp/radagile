<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\User;
use App\Services\StripePlanSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeStripe;
use Tests\TestCase;

class StripePlanSyncTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private FakeStripe $stripe;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cashier.secret' => 'sk_test_123', 'cashier.currency' => 'usd']);
        $this->stripe = new FakeStripe;
        $this->app->instance(StripePlanSync::class, new StripePlanSync($this->stripe));
        $this->admin = User::role('Admin')->firstOrFail();
    }

    private function planData(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Team Plan', 'description' => 'For growing teams', 'price' => '19.00',
            'interval' => 'monthly', 'is_active' => '1', 'max_teams' => 3, 'max_members' => 15,
        ];
    }

    public function test_creating_a_paid_plan_creates_its_stripe_product_and_price(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData())
            ->assertRedirect(route('admin.plans.index'))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'synced to Stripe (test mode)'));

        $plan = Plan::where('name', 'Team Plan')->firstOrFail();
        $price = $this->stripe->priceStore[$plan->stripe_price_id];

        $this->assertNotNull($plan->stripe_product_id);
        $this->assertFalse($plan->stripe_livemode);
        $this->assertSame('Radagile Team', $this->stripe->productStore[$plan->stripe_product_id]['name']);
        $this->assertSame(1900, $price['unit_amount']);
        $this->assertSame('usd', $price['currency']);
        $this->assertSame(['interval' => 'month'], $price['recurring']);
    }

    public function test_changing_the_price_creates_a_new_stripe_price_and_archives_the_old(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData());
        $plan = Plan::where('name', 'Team Plan')->firstOrFail();
        $oldPrice = $plan->stripe_price_id;

        $this->actingAs($this->admin)->put(route('admin.plans.update', $plan), $this->planData(['price' => '24.00', 'interval' => 'yearly']));

        $plan->refresh();
        $this->assertNotSame($oldPrice, $plan->stripe_price_id);
        $this->assertFalse($this->stripe->priceStore[$oldPrice]['active']);
        $this->assertSame(2400, $this->stripe->priceStore[$plan->stripe_price_id]['unit_amount']);
        $this->assertSame(['interval' => 'year'], $this->stripe->priceStore[$plan->stripe_price_id]['recurring']);
    }

    public function test_renaming_updates_the_product_without_a_new_price(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData());
        $plan = Plan::where('name', 'Team Plan')->firstOrFail();
        $price = $plan->stripe_price_id;

        $this->actingAs($this->admin)->put(route('admin.plans.update', $plan), $this->planData(['name' => 'Squad Plan']));

        $this->assertSame($price, $plan->fresh()->stripe_price_id);
        $this->assertSame('Radagile Squad', $this->stripe->productStore[$plan->stripe_product_id]['name']);
    }

    public function test_deactivating_archives_the_price_and_reactivating_restores_it(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData());
        $plan = Plan::where('name', 'Team Plan')->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.plans.update', $plan), $this->planData(['is_active' => '0']));
        $this->assertFalse($this->stripe->priceStore[$plan->stripe_price_id]['active']);

        $this->actingAs($this->admin)->put(route('admin.plans.update', $plan), $this->planData(['is_active' => '1']));
        $this->assertTrue($this->stripe->priceStore[$plan->fresh()->stripe_price_id]['active']);
    }

    public function test_free_plans_never_touch_stripe(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData(['name' => 'Starter', 'price' => '0', 'interval' => 'free']));

        $this->assertSame([], $this->stripe->calls);
        $this->assertNull(Plan::where('name', 'Starter')->value('stripe_price_id'));
    }

    public function test_switching_to_live_keys_creates_fresh_live_ids(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData());
        $plan = Plan::where('name', 'Team Plan')->firstOrFail();
        $testProduct = $plan->stripe_product_id;

        config(['cashier.secret' => 'sk_live_456']);
        $this->artisan('stripe:sync-plans')->assertSuccessful();

        $plan->refresh();
        $this->assertTrue($plan->stripe_livemode);
        $this->assertNotSame($testProduct, $plan->stripe_product_id);
    }

    public function test_without_stripe_keys_the_plan_still_saves_with_a_warning(): void
    {
        config(['cashier.secret' => null]);
        $this->app->forgetInstance(StripePlanSync::class);

        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData())
            ->assertSessionHas('error', fn ($m) => str_contains($m, "Stripe isn't configured"));

        $this->assertDatabaseHas('plans', ['name' => 'Team Plan', 'stripe_price_id' => null]);
    }

    public function test_deleting_a_plan_archives_it_in_stripe(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData());
        $plan = Plan::where('name', 'Team Plan')->firstOrFail();

        $this->actingAs($this->admin)->delete(route('admin.plans.destroy', $plan));

        $this->assertFalse($this->stripe->priceStore[$plan->stripe_price_id]['active']);
        $this->assertFalse($this->stripe->productStore[$plan->stripe_product_id]['active']);
    }

    public function test_plans_page_shows_stripe_status(): void
    {
        $this->actingAs($this->admin)->post(route('admin.plans.store'), $this->planData());

        $this->actingAs($this->admin)->get(route('admin.plans.index'))
            ->assertOk()
            ->assertSee('Synced')
            ->assertSee('Not sold via Stripe')
            ->assertSee('dashboard.stripe.com/test/products/', false);

        $plan = Plan::where('name', 'Team Plan')->firstOrFail();
        $this->actingAs($this->admin)->get(route('admin.plans.edit', $plan))
            ->assertOk()->assertSee($plan->stripe_price_id)->assertDontSee('name="stripe_price_id"', false);
        $this->actingAs($this->admin)->get(route('admin.plans.create'))
            ->assertOk()->assertSee('created in Stripe automatically');
    }
}
