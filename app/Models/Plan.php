<?php

namespace App\Models;

use App\Services\Ai\Ai;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'interval',
        'is_active',
        'stripe_price_id',
        'stripe_product_id',
        'stripe_livemode',
        'max_teams',
        'max_members',
        'max_organizations',
        'ai_monthly_limit',
        'features',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'features' => 'array',
        'stripe_livemode' => 'boolean',
        'ai_monthly_limit' => 'integer',
        'max_organizations' => 'integer',
    ];

    /**
     * Admin-managed and rarely changes — cache instead of hitting the DB on
     * every page that lists plans (signup, billing, admin user forms, etc.).
     */
    public static function cached()
    {
        return Cache::remember('plans', now()->addHour(), fn () => static::all());
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('plans'));
        static::deleted(fn () => Cache::forget('plans'));
    }

    /**
     * All toggleable features available across plans.
     * Key   = machine name used in code checks.
     * Value = human-readable label shown in admin UI.
     */
    public static array $availableFeatures = [
        'view-results-detail' => 'Detailed Results & Analytics',
        'export-results' => 'Export Results (CSV)',
        'api-access' => 'Reporting API for organizations',
    ];

    /**
     * The free plan users fall back to (interval "free", else the
     * "Free Plan" row the registration flow assigns).
     */
    public static function free(): ?self
    {
        return static::where('interval', 'free')->orderBy('id')->first()
            ?? static::where('name', 'Free Plan')->first();
    }

    /** Readable name for a plan feature key, including AI tools ("ai-explain"). */
    public static function featureLabel(string $key): string
    {
        return self::$availableFeatures[$key] ?? Ai::planFeatures()[$key] ?? $key;
    }

    /**
     * What this plan includes, in plain words, built from its current limits
     * and features (pricing section, dashboard, billing). Changing a plan in
     * Admin → Plans changes these straight away.
     *
     * @return list<string>
     */
    public function highlights(): array
    {
        $lines = [
            $this->max_teams ? $this->max_teams.' '.str('team')->plural($this->max_teams) : null,
            $this->max_members ? 'Up to '.$this->max_members.' '.str('member')->plural($this->max_members).' per team' : null,
            match (true) {
                $this->max_organizations === null => 'Unlimited organizations',
                $this->max_organizations > 0 => $this->max_organizations.' '.str('organization')->plural($this->max_organizations).' to compare teams',
                default => null,
            },
        ];

        $aiTools = collect(Ai::planFeatures())->filter(fn ($label, $key) => $this->hasFeature($key));
        if ($aiTools->isNotEmpty() && $this->ai_monthly_limit !== 0) {
            $lines[] = $this->ai_monthly_limit === null
                ? 'Unlimited AI uses'
                : number_format($this->ai_monthly_limit).' AI '.str('use')->plural($this->ai_monthly_limit).' per person each month';
            foreach ($aiTools as $label) {
                $lines[] = 'AI: '.$label;
            }
        }

        foreach ((array) $this->features as $key) {
            if (isset(self::$availableFeatures[$key])) {
                $lines[] = self::$availableFeatures[$key];
            }
        }

        return array_values(array_filter($lines));
    }

    public function hasFeature(string $key): bool
    {
        return in_array($key, $this->features ?? [], true);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
