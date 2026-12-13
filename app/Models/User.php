<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Cashier\Billable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use Billable, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'remaining_invites',
        'invite_code',
        'is_active',
        'last_login_at',
        'force_password_reset',
        'email_verified_at',
        'stripe_id',
        'pm_type',
        'pm_last_four',
        'trial_ends_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'last_login_at' => 'datetime',
        'force_password_reset' => 'boolean',
    ];

    /**
     * The user's Radagile plan (app `subscriptions` table). Named so it
     * doesn't override Cashier's subscription()/subscriptions(), which are
     * the Stripe subscriptions (stripe_subscriptions).
     */
    public function planSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function planSubscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Return the user's active subscription, if any.
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->planSubscriptions()->where('is_active', true)->first();
    }

    /**
     * Check if the user is subscribed to a given plan.
     */
    public function subscribedTo(Plan $plan): bool
    {
        $activeSubscription = $this->activeSubscription();

        return $activeSubscription && $activeSubscription->plan_id === $plan->id;
    }

    /**
     * Determine if the user is on the free tier.
     * (Checks if they are subscribed to a free plan)
     */
    public function onFreeTier(): bool
    {
        $freePlan = Plan::where('price', 0)->first();

        return $freePlan && $this->subscribedTo($freePlan);
    }

    /**
     * Query Scope: Get only active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function teamsOwned()
    {
        return $this->hasMany(Team::class, 'owner_id', 'id');
    }

    /** Organizations this user owns. */
    public function organizationsOwned()
    {
        return $this->hasMany(Organization::class, 'owner_id');
    }

    /** Organizations this user is an admin or member of (not owner). */
    public function organizations()
    {
        return $this->belongsToMany(Organization::class)->withPivot('role')->withTimestamps();
    }

    /**
     * Every organization the user is in, by name, each with their role
     * ('owner', 'admin' or 'member').
     *
     * @return Collection<int, array{name: string, role: string}>
     */
    public function organizationRoles(): Collection
    {
        return $this->organizationsOwned->map(fn ($o) => ['name' => $o->name, 'role' => 'owner'])
            ->concat($this->organizations->map(fn ($o) => ['name' => $o->name, 'role' => $o->pivot->role]))
            ->sortBy('name')->values();
    }

    public function teamsMemberOf()
    {
        return $this->belongsToMany(Team::class, 'team_user', 'user_id', 'team_id');
    }

    public function canCreateTeam(): bool
    {
        $plan = $this->activeSubscription()?->plan;
        if (! $plan) {
            return false;
        }

        return $this->teamsOwned()->count() < $plan->max_teams;
    }

    /** Organizations this user may own on their plan; null = unlimited (admins too). */
    public function organizationLimit(): ?int
    {
        if ($this->hasPermissionTo('access-admin-panel')) {
            return null;
        }

        $plan = $this->activeSubscription()?->plan;

        return $plan ? $plan->max_organizations : 0;
    }

    /**
     * Whether the plan allows creating another organization. Only owned ones
     * count; joining someone else's never does. Going over (e.g. after a
     * downgrade) keeps existing organizations and only blocks new ones.
     */
    public function canCreateOrganization(): bool
    {
        $limit = $this->organizationLimit();

        return $limit === null || $this->organizationsOwned()->count() < $limit;
    }

    public function canAddMemberToTeam(Team $team): bool
    {
        $plan = $this->activeSubscription()?->plan;
        if (! $plan) {
            return false;
        }

        return $team->members()->count() < $plan->max_members;
    }

    /**
     * Whether the user can create assessments for at least one team: admins,
     * team owners, and members the owner has allowed to.
     */
    public function canCreateAssessments(): bool
    {
        return $this->hasPermissionTo('manage-assessments')
            || $this->teamsOwned()->exists()
            || $this->teamsMemberOf()->wherePivot('can_create_assessments', true)->exists();
    }

    public function planHasFeature(string $feature): bool
    {

        if ($this->hasPermissionTo('access-admin-panel')) {
            return true;
        }
        $plan = $this->activeSubscription()?->plan;

        return $plan?->hasFeature($feature) ?? false;
    }
}
