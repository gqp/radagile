<?php

namespace App\Models;

use App\Services\TeamMaturityService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * An optional group of teams. Roles: the owner (organizations.owner_id),
 * then admins and members (organization_user.role).
 *
 * - Owner and admins: the organization dashboard (team averages only, never
 *   individual scores or comments), invite and remove people, remove teams.
 * - Members: can put teams they own into the organization.
 * - The owner can also change roles and delete the organization.
 */
class Organization extends Model
{
    /** Roles stored in organization_user.role, in form order. */
    public const ROLES = ['member' => 'Member', 'admin' => 'Admin'];

    /** Teams with results needed before averages are shown to a team. */
    public const MIN_TEAMS_FOR_COMPARISON = 2;

    protected $fillable = ['name', 'description', 'owner_id'];

    protected static function booted(): void
    {
        static::deleted(fn (self $org) => $org->forgetMaturity());
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(OrganizationApiKey::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(OrganizationInvitation::class);
    }

    public function isOwner(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    /** 'owner', 'admin', 'member' or null. */
    public function roleOf(User $user): ?string
    {
        if ($this->isOwner($user)) {
            return 'owner';
        }

        return $this->members()->where('users.id', $user->id)->value('organization_user.role');
    }

    public function hasMember(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }

    /** Owner or admin: dashboard, people and teams. */
    public function canManage(User $user): bool
    {
        return in_array($this->roleOf($user), ['owner', 'admin'], true);
    }

    /** Every organization the user owns or belongs to, by name. */
    public static function forUser(User $user)
    {
        return static::where('owner_id', $user->id)
            ->orWhereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->orderBy('name');
    }

    /** Pending (unexpired) invitations. */
    public function pendingInvitations(): HasMany
    {
        return $this->invitations()->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Maturity entries for this organization's teams (TeamMaturityService),
     * cached briefly; cleared when a team joins or leaves.
     */
    public function maturity()
    {
        return Cache::remember($this->maturityCacheKey(), now()->addMinutes(15), fn () => app(TeamMaturityService::class)
            ->build($this->teams()->with(['members', 'framework', 'domain'])->orderBy('name')->get()));
    }

    /**
     * The organization's average overall score and per-practice averages
     * from each team's latest closed assessment, or null until at least
     * MIN_TEAMS_FOR_COMPARISON teams have results.
     *
     * @return array{overall: float, categories: Collection, teams: int}|null
     */
    public function benchmark(): ?array
    {
        $rated = $this->maturity()->filter(fn ($entry) => $entry['overall'] !== null);
        if ($rated->count() < self::MIN_TEAMS_FOR_COMPARISON) {
            return null;
        }

        return [
            'overall' => round($rated->avg('overall'), 2),
            'categories' => app(TeamMaturityService::class)->orgCategoryAverages($rated),
            'teams' => $rated->count(),
        ];
    }

    /** Average overall score of teams with results (any number), or null. */
    public function averageScore(): ?float
    {
        $rated = $this->maturity()->filter(fn ($entry) => $entry['overall'] !== null);

        return $rated->isNotEmpty() ? round($rated->avg('overall'), 2) : null;
    }

    public function forgetMaturity(): void
    {
        Cache::forget($this->maturityCacheKey());
    }

    private function maturityCacheKey(): string
    {
        return "organization.{$this->id}.maturity";
    }
}
