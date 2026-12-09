<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Services\StripePlanSync;
use Illuminate\Console\Command;

/**
 * Push every plan to Stripe. Run after switching STRIPE_SECRET from test to
 * live (or back): plans get product/price ids for the new mode.
 */
class SyncStripePlans extends Command
{
    protected $signature = 'stripe:sync-plans';

    protected $description = 'Create or update the Stripe product and price for every paid plan';

    public function handle(StripePlanSync $sync): int
    {
        if (! StripePlanSync::configured()) {
            $this->error('STRIPE_SECRET is not set.');

            return self::FAILURE;
        }

        $this->info('Stripe mode: '.(StripePlanSync::liveMode() ? 'live' : 'test'));
        $failed = false;

        foreach (Plan::orderBy('id')->get() as $plan) {
            try {
                $result = $sync->sync($plan);
                $this->line(sprintf('  %-20s %s %s', $plan->name, $result, $plan->stripe_price_id ?? ''));
            } catch (\Throwable $e) {
                $failed = true;
                $this->error("  {$plan->name}: {$e->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
