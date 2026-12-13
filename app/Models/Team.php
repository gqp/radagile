<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Team extends Model
{
    use HasFactory;

    /** Visibility values for `type`, in form order. */
    public const TYPES = ['private' => 'Private', 'public' => 'Public'];

    protected $attributes = [
        'type' => 'private',
    ];

    protected $fillable = [
        'name',
        'description',
        'type', // visibility: 'private' (default) or 'public', see TYPES
        'team_domain_id', // References the `team_domains` table
        'team_framework_id',   // References the `team_frameworks` table
        'owner_id',
        'organization_id', // optional, see Organization
        'open_to_join_requests',
    ];

    protected $casts = [
        'open_to_join_requests' => 'boolean',
    ];

    public function isPublic(): bool
    {
        return $this->type === 'public';
    }

    public function isPrivate(): bool
    {
        return $this->type === 'private';
    }

    /**
     * Relationship with the owner of the team.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Put the team in an organization (or take it out with null), keeping
     * both organizations' cached averages current.
     */
    public function moveToOrganization(?int $organizationId): void
    {
        $previous = $this->organization;
        $this->update(['organization_id' => $organizationId]);
        $previous?->forgetMaturity();
        $this->unsetRelation('organization');
        $this->organization?->forgetMaturity();
    }

    /**
     * Relationship with all members of the team.
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_user')
            ->withPivot('role', 'can_create_assessments')
            ->withTimestamps();

    }

    /**
     * Relationship for invitations.
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    /**
     * Relationship for join requests.
     */
    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    /**
     * Whether $user can approve/reject join requests for this team — the
     * owner always can, plus any member whose team role has been granted
     * the 'approve-join-requests' permission.
     */
    public function canApproveJoinRequests(User $user): bool
    {
        if ($user->id === $this->owner_id) {
            return true;
        }

        $role = $this->members()->where('users.id', $user->id)->first()?->pivot->role;

        if (! $role) {
            return false;
        }

        return TeamMemberRole::where('slug', $role)->first()?->hasPermission('approve-join-requests') ?? false;
    }

    /**
     * Relationship for assessment templates saved by this team.
     */
    public function templates(): HasMany
    {
        return $this->hasMany(AssessmentTemplate::class);
    }

    /**
     * Whether $user can create assessments (and use team templates:
     * pick / save-as-template / request-public) for this team: the owner
     * always; other members when team_user.can_create_assessments is on.
     * Not plan-gated (AI generation still is).
     */
    public function canManageAssessments(User $user): bool
    {
        // Can create assessments for this team: the owner always; other
        // members when the owner has ticked "Can create assessments" for them.
        if ($user->id === $this->owner_id) {
            return true;
        }

        return (bool) $this->members()->where('users.id', $user->id)->first()?->pivot->can_create_assessments;
    }

    /**
     * Can manage this particular assessment (edit the draft, publish, close,
     * delete): its creator, the team owner, or a site admin.
     */
    public function canManageAssessment(Assessment $assessment, User $user): bool
    {
        return $assessment->created_by === $user->id
            || $user->id === $this->owner_id
            || $user->hasPermissionTo('manage-assessments');
    }

    /**
     * Scope: Get teams owned by a specific user.
     */
    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('owner_id', $userId);
    }

    /**
     * Scope: Get teams currently accepting join requests.
     */
    public function scopeOpenToJoinRequests($query)
    {
        return $query->where('open_to_join_requests', true);
    }

    /**
     * Scope: teams every user may see on Browse (public ones).
     */
    public function scopePublic($query)
    {
        return $query->where('type', 'public');
    }

    /**
     * Whether people can ask to join from Browse: the team must be public
     * (private teams are invite-only and hidden) and open to requests.
     */
    public function acceptsJoinRequests(): bool
    {
        return $this->isPublic() && $this->open_to_join_requests;
    }

    /**
     * Scope: Get public or private teams.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Check if a user has exceeded their team limit (e.g., 2 for free users).
     */
    public static function canCreateMoreTeams(User $user): bool
    {
        if ($user->hasPermissionTo('manage-teams')) {
            return true;
        }

        return $user->canCreateTeam();
    }

    public function questions()
    {
        return $this->hasManyThrough(
            Question::class,
            QuestionCategory::class,
            'team_domain',   // Foreign key on QuestionCategory table
            'category_id',   // Foreign key on Question table
            'team_domain',   // Local key on Team table
            'id'             // Local key on QuestionCategory table
        );
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function domain()
    {
        return $this->belongsTo(TeamDomain::class, 'team_domain_id');
    }

    public function framework(): BelongsTo
    {
        return $this->belongsTo(TeamFramework::class, 'team_framework_id');
    }

    /**
     * Practices the team chose that differ from its framework's defaults.
     * Empty = the team follows its framework's defaults (see practices()).
     */
    public function practiceOverrides(): BelongsToMany
    {
        return $this->belongsToMany(QuestionCategory::class, 'question_category_team');
    }

    /**
     * The practices (question categories) this team's assessments draw on:
     * its own choice if it made one, otherwise its framework's defaults.
     *
     * @return Collection<int, QuestionCategory>
     */
    public function practices(): Collection
    {
        $chosen = $this->practiceOverrides()->orderBy('name')->get();

        return $chosen->isNotEmpty()
            ? $chosen
            : QuestionCategory::defaultForFramework($this->team_framework_id)->orderBy('name')->get();
    }

    /** @return array<int, int> */
    public function practiceIds(): array
    {
        return $this->practices()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function followsFrameworkPractices(): bool
    {
        return ! $this->practiceOverrides()->exists();
    }

    /**
     * Save the team's practices. Matching its framework's defaults (or
     * nothing chosen) stores nothing, so the team keeps following the
     * defaults as they change.
     *
     * @param  array<int, int|string>|null  $categoryIds
     */
    public function syncPractices(?array $categoryIds): void
    {
        $ids = collect($categoryIds ?? [])->map(fn ($id) => (int) $id)->filter()->unique()->sort()->values();
        $defaults = QuestionCategory::defaultForFramework($this->team_framework_id)
            ->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();

        $this->practiceOverrides()->sync($ids->isEmpty() || $ids->all() === $defaults->all() ? [] : $ids->all());
    }
}
