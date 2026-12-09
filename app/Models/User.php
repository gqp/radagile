<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Cashier\Billable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Models\Role;


class User extends Authenticatable implements MustVerifyEmail
{
    use HasRoles, HasFactory, Notifiable, Billable;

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
     * A user has one subscription.
     */
    public function subscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    // Define the `subscriptions` relationship
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }


    /**
     * Return the user's active subscription, if any.
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->where('is_active', true)->first();
    }

    /**
     * Check if the user is subscribed to a given plan.
     *
     * @param  Plan  $plan
     * @return bool
     */
    public function subscribedTo(Plan $plan): bool
    {
        $activeSubscription = $this->activeSubscription();
        return $activeSubscription && $activeSubscription->plan_id === $plan->id;
    }

    /**
     * Determine if the user is on the free tier.
     * (Checks if they are subscribed to a free plan)
     *
     * @return bool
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

    public function teamsMemberOf()
    {
        return $this->belongsToMany(Team::class, 'team_user', 'user_id', 'team_id');
    }

    public function canCreateTeam(): bool
    {
        $plan = $this->activeSubscription()?->plan;
        if (!$plan) {
            return false;
        }
        return $this->teamsOwned()->count() < $plan->max_teams;
    }

    public function canAddMemberToTeam(Team $team): bool
    {
        $plan = $this->activeSubscription()?->plan;
        if (!$plan) {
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
