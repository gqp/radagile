<?php

namespace App\Http\Controllers;

use App\Jobs\RunDemoDataSeeder;
use App\Models\AiUsage;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\Ai\Ai;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function profile()
    {
        return view('dashboard.admin.profile');
    }

    public function settings()
    {
        $monthStart = now()->startOfMonth();

        return view('dashboard.admin.settings', [
            'demoData' => DemoDataSeeder::status(),
            'demoDataQueued' => $this->demoDataJobQueued(),
            'ai' => [
                'configured' => Ai::configured(),
                'model' => config('services.anthropic.model'),
                'features' => collect(Ai::FEATURES)->map(fn ($label, $key) => [
                    'key' => $key,
                    'label' => $label,
                    'help' => Ai::FEATURE_HELP[$key] ?? null,
                    'on' => (bool) Setting::get('ai_feature_'.$key),
                ])->values(),
                'enabled' => (bool) Setting::get('ai_enabled'),
                'usesThisMonth' => AiUsage::where('status', 'success')->where('created_at', '>=', $monthStart)->count(),
                'costThisMonth' => (float) AiUsage::where('created_at', '>=', $monthStart)->sum('cost_usd'),
                'sharedThisMonth' => AiUsage::where('status', 'shared')->where('created_at', '>=', $monthStart)->count(),
                'byFeature' => AiUsage::where('created_at', '>=', $monthStart)->where('status', 'success')
                    ->selectRaw('feature, count(*) as uses, sum(cost_usd) as cost')->groupBy('feature')->get(),
                'plans' => Plan::orderBy('price')->get(['id', 'name', 'ai_monthly_limit', 'features']),
            ],
        ]);
    }

    /**
     * Whether a "generate demo data" job is still waiting for, or being run
     * by, the queue worker. Only knowable with the database queue driver.
     */
    private function demoDataJobQueued(): bool
    {
        if (config('queue.default') !== 'database') {
            return false;
        }

        return DB::table(config('queue.connections.database.table', 'jobs'))
            ->where('payload', 'like', '%RunDemoDataSeeder%')
            ->exists();
    }

    /**
     * Queue the demo data seeder — it generates 9 months of historical
     * assessments across several teams, which is too slow to run inline in
     * a web request, so it runs on the queue worker instead.
     */
    public function runDemoDataSeeder()
    {
        RunDemoDataSeeder::dispatch();

        return back()->with('success', 'Demo data generation has been queued. It can take a minute or two to finish — refresh this page to see the demo data status update.');
    }

    /**
     * Deleting demo teams/users cascades through everything under them
     * (assessments, responses, subscriptions, etc.) via foreign keys, so
     * this is fast enough to run inline rather than queueing it.
     */
    /**
     * Admin → Settings → AI assistant: the master switch and one switch per
     * feature. Limits per plan are set on each plan.
     */
    public function updateAi(Request $request)
    {
        Setting::updateOrCreate(['name' => 'ai_enabled'], ['value' => $request->boolean('ai_enabled')]);
        foreach (array_keys(Ai::FEATURES) as $key) {
            Setting::updateOrCreate(['name' => 'ai_feature_'.$key], ['value' => $request->boolean('ai_feature_'.$key)]);
        }

        return redirect()->route('admin.settings')->with('success', 'AI assistant settings saved.');
    }

    /**
     * Admin → Settings → Live homepage: switch "/" between the Coming Soon
     * page and the landing page.
     */
    public function updateHomepage(Request $request)
    {
        $live = $request->boolean('homepage_live');

        Setting::updateOrCreate(['name' => 'homepage_live'], ['value' => $live]);

        return redirect()->route('admin.settings')->with('success', $live
            ? 'The landing page is now live at '.url('/').'.'
            : 'The homepage is back to the Coming Soon page.');
    }

    public function removeDemoData()
    {
        try {
            $counts = (new DemoDataSeeder)->tearDown();
        } catch (\RuntimeException $e) {
            // Refused because a real team would be cascade-deleted; see tearDown().
            return back()->with('error', $e->getMessage());
        }

        if (array_sum($counts) === 0) {
            return back()->with('info', 'No demo data found to remove.');
        }

        return back()->with('success', "Removed demo data: {$counts['users']} users, {$counts['teams']} teams, {$counts['invites']} invite codes, {$counts['organizations']} organizations — along with all assessments, responses, and subscriptions tied to them.");
    }

    public function updateName(Request $request)
    {
        // Validate the new name
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        // Update the admin's name (use the currently logged-in admin)
        $admin = Auth::user();
        $admin->update([
            'name' => $request->name,
        ]);

        // Redirect back with a success message
        return back()->with('success', 'Name updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()], // 'confirmed' means password_confirmation is required
        ]);

        $admin = Auth::user(); // Get the currently logged-in admin

        // Check if the current password matches the one in the database
        if (! Hash::check($request->current_password, $admin->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        try {
            // Update the admin's password
            $admin->update([
                'password' => Hash::make($request->password), // Hash the new password before storing it
            ]);

            // Redirect back with a success message
            return back()->with('success', 'Password updated successfully!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'An unexpected error occurred. Please try again later.']);
        }
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.Auth::id(), // Validate unique email except for current user
        ]);

        $admin = Auth::user();

        try {
            $emailChanged = strcasecmp($admin->email, $request->email) !== 0;

            $admin->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);

            // A new address must be verified before it's trusted for logins,
            // invites and password resets.
            if ($emailChanged) {
                $admin->forceFill(['email_verified_at' => null])->save();
                $admin->sendEmailVerificationNotification();

                return redirect()->route('verification.notice')
                    ->with('resent', true);
            }

            return back()->with('success', 'Profile updated successfully!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'An unexpected error occurred. Please try again later.']);
        }
    }
}
