<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Searchable;
use App\Http\Controllers\Concerns\Sortable;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Ai\Ai;
use App\Services\StripePlanSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    use Searchable, Sortable;

    /**
     * Show all plans for the admin to manage.
     */
    public function indexPlans(): View
    {
        $plans = Plan::cached();

        return view('dashboard.admin.subscriptions.plans.index', compact('plans'));
    }

    /**
     * Show all subscriptions for the admin to manage.
     */
    public function indexSubscriptions(): View
    {
        $query = Subscription::with(['user', 'plan']);
        $this->applySearch($query, ['user.name', 'user.email', 'plan.name']);
        $this->applySort($query, ['starts_at', 'ends_at', 'is_active'], 'starts_at', 'desc');
        $subscriptions = $query->paginate(15)->withQueryString();

        if (request()->ajax()) {
            return view('dashboard.admin.subscriptions._results', compact('subscriptions'));
        }

        return view('dashboard.admin.subscriptions.index', compact('subscriptions'));
    }

    /**
     * Show the form to create a new plan.
     */
    public function createPlan(): View
    {
        $availableFeatures = Plan::$availableFeatures;

        return view('dashboard.admin.subscriptions.plans.create', compact('availableFeatures'));
    }

    public function editPlan(Plan $plan): View
    {
        $availableFeatures = Plan::$availableFeatures;

        return view('dashboard.admin.subscriptions.plans.edit', compact('plan', 'availableFeatures'));
    }

    /**
     * Store a new plan in the database.
     */
    public function storePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'interval' => 'required|string|in:free,monthly,yearly,lifetime',
            'is_active' => 'required|boolean',
            'max_teams' => 'required|integer|min:0',
            'max_members' => 'required|integer|min:0',
            'max_organizations' => 'nullable|integer|min:0',
            'ai_monthly_limit' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
            'features.*' => 'string|in:'.implode(',', array_merge(array_keys(Plan::$availableFeatures), array_keys(Ai::planFeatures()))),
        ]);

        $validated['features'] = $request->input('features', []);

        $plan = Plan::create($validated);

        return $this->syncWithStripe($plan, 'Plan created');
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'interval' => 'required|string|in:free,monthly,yearly,lifetime',
            'is_active' => 'required|boolean',
            'max_teams' => 'required|integer|min:0',
            'max_members' => 'required|integer|min:0',
            'max_organizations' => 'nullable|integer|min:0',
            'ai_monthly_limit' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
            'features.*' => 'string|in:'.implode(',', array_merge(array_keys(Plan::$availableFeatures), array_keys(Ai::planFeatures()))),
        ]);

        $validated['features'] = $request->input('features', []);

        $plan->update($validated);

        return $this->syncWithStripe($plan, 'Plan updated');
    }

    public function destroyPlan(Plan $plan): RedirectResponse
    {
        // Check if the plan has associated subscriptions
        if ($plan->subscriptions()->exists()) {
            return redirect()->route('admin.plans.index')
                ->with('error', 'Cannot delete plan. Subscriptions are associated with it.');
        }

        try {
            app(StripePlanSync::class)->archive($plan);
        } catch (\Throwable $e) {
            report($e);
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')
            ->with('success', 'Plan deleted successfully!');
    }

    /**
     * Push the plan to Stripe (product + price) and report how it went.
     * The plan is saved either way; a Stripe problem is shown as a warning.
     */
    private function syncWithStripe(Plan $plan, string $done): RedirectResponse
    {
        $redirect = redirect()->route('admin.plans.index');

        try {
            $result = app(StripePlanSync::class)->sync($plan);
        } catch (\Throwable $e) {
            report($e);

            return $redirect->with('error', "{$done}, but syncing it to Stripe failed: {$e->getMessage()}");
        }

        return match ($result) {
            StripePlanSync::SYNCED => $redirect->with('success', "{$done} and synced to Stripe (".(StripePlanSync::liveMode() ? 'live' : 'test').' mode).'),
            StripePlanSync::NOT_CONFIGURED => $redirect->with('error', "{$done}, but Stripe isn't configured (no STRIPE_SECRET), so it can't be sold yet."),
            default => $redirect->with('success', "{$done}."),
        };
    }

    public function editSubscription(Subscription $subscription): View
    {
        $users = User::all(); // Fetch all users
        $plans = Plan::cached(); // Fetch all plans

        return view('dashboard.admin.subscriptions.edit', compact('subscription', 'plans', 'users'));
    }

    /**
     * Show the form to create a new subscription.
     */
    public function createSubscription(): View
    {
        $users = User::all(); // Fetch all users
        $plans = Plan::cached(); // Fetch all plans

        return view('dashboard.admin.subscriptions.create', compact('users', 'plans'));
    }

    /**
     * Store a new subscription in the database.
     */
    public function storeSubscription(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'plan_id' => 'required|exists:plans,id',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'required|boolean',
        ]);

        Subscription::create($validated);

        return redirect()->route('admin.subscriptions.index')->with('message', 'Subscription created successfully!');
    }

    public function updateSubscription(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'required|boolean',
        ]);

        $subscription->update($validated);

        return redirect()->route('admin.subscriptions.index')->with('message', 'Subscription updated successfully!');
    }

    public function destroySubscription(Subscription $subscription): RedirectResponse
    {
        $subscription->delete();

        return redirect()->route('admin.subscriptions.index')
            ->with('message', 'Subscription deleted successfully!');
    }

    public function subscribeToFreePlan(): RedirectResponse
    {
        $user = auth()->user();

        if ($user->activeSubscription()) {
            return redirect()->route('user.dashboard')
                ->with('info', 'You already have an active subscription.');
        }

        $freePlan = Plan::where('interval', 'free')->where('is_active', true)->first();

        if (! $freePlan) {
            return redirect()->route('user.dashboard')
                ->with('error', 'The free plan is not available at this time.');
        }

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'starts_at' => now(),
            'ends_at' => null,
            'is_active' => true,
        ]);

        return redirect()->route('user.dashboard')
            ->with('success', 'You are now on the free plan.');
    }

    public function accessFeature(): JsonResponse
    {
        $user = auth()->user();
        $subscription = $user->activeSubscription();

        if (! $subscription) {
            return response()->json(['access' => false, 'message' => 'No active subscription.'], 403);
        }

        return response()->json(['access' => true, 'plan' => $subscription->plan->name]);
    }

    public function checkFreeTier(): JsonResponse
    {
        $user = auth()->user();

        return response()->json(['on_free_tier' => $user->onFreeTier()]);
    }
}
