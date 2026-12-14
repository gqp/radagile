<?php

namespace App\Providers;

use App\Http\Middleware\ForcePasswordReset;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Models\StripeSubscription;
use App\Models\StripeSubscriptionItem;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        // Cashier's Stripe subscriptions live in stripe_subscriptions /
        // stripe_subscription_items; `subscriptions` is the app's plan table.
        Cashier::useSubscriptionModel(StripeSubscription::class);
        Cashier::useSubscriptionItemModel(StripeSubscriptionItem::class);

        // Register middleware aliases
        Route::aliasMiddleware('force.password.reset', ForcePasswordReset::class);

        // Baseline password complexity: 8+ chars, upper + lower case, at least one number and one symbol.
        Password::defaults(function () {
            return Password::min(8)->mixedCase()->numbers()->symbols();
        });

        // Brute-force protection: 5 login attempts per minute, keyed by email+IP so one
        // attacker can't lock out a legitimate user, but can't hammer a single account either.
        RateLimiter::for('login', function ($request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        // Reporting API: 60 requests a minute per API key (per IP without one).
        RateLimiter::for('reporting-api', function ($request) {
            $key = $request->attributes->get('apiKey');

            return Limit::perMinute(60)->by($key ? 'key:'.$key->id : 'ip:'.$request->ip())
                ->response(fn () => response()->json(['message' => 'Too many requests. The limit is 60 a minute per key.'], 429));
        });

        // This app ships Bootstrap, not Tailwind — Laravel's default pagination
        // view relies on Tailwind classes that don't apply here, leaving the
        // prev/next arrow SVGs unstyled at native (huge) size.
        Paginator::useBootstrapFive();

        // Route the two built-in auth notifications through our branded
        // Mailables instead of Laravel's plain default template, so every
        // email the app sends looks consistent.
        VerifyEmail::toMailUsing(function ($notifiable, $verificationUrl) {
            return (new VerifyEmailMail($notifiable->name, $verificationUrl))
                ->to($notifiable->getEmailForVerification());
        });

        ResetPassword::toMailUsing(function ($notifiable, $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new ResetPasswordMail($notifiable->name, $url))
                ->to($notifiable->getEmailForPasswordReset());
        });
    }
}
