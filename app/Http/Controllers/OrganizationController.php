<?php

namespace App\Http\Controllers;

use App\Mail\OrganizationInvite;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\Setting;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMaturityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Organizations (optional groups of teams), for signed-in users. Who can do
 * what is in App\Models\Organization. The dashboard shows team averages
 * only: never individual people's scores or comments.
 */
class OrganizationController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('dashboard.user.organizations.index', [
            'canCreate' => $user->canCreateOrganization(),
            'limit' => $user->organizationLimit(),
            'organizations' => Organization::forUser($user)->withCount(['teams', 'members'])->get(),
            'invitations' => OrganizationInvitation::pendingFor($user->email)->get(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! auth()->user()->canCreateOrganization()) {
            return redirect()->route('user.organizations.index')->with('error', $this->limitMessage());
        }

        return view('dashboard.user.organizations.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->canCreateOrganization()) {
            return redirect()->route('user.organizations.index')->with('error', $this->limitMessage());
        }
        $validated = $this->validateDetails($request);

        $organization = Organization::create([...$validated, 'owner_id' => $user->id]);

        // Bring along the teams they picked (only teams they own and not already in one).
        $teamIds = collect($request->input('teams', []))->map(fn ($id) => (int) $id);
        Team::whereIn('id', $teamIds)->where('owner_id', $user->id)->whereNull('organization_id')
            ->get()->each(fn (Team $team) => $team->moveToOrganization($organization->id));

        return redirect()->route('user.organizations.show', $organization)
            ->with('success', "{$organization->name} is set up. Invite admins and members, or add your teams.");
    }

    public function show(Organization $organization): View
    {
        $user = auth()->user();
        $role = $organization->roleOf($user);
        abort_if($role === null, 403);

        $data = [
            'organization' => $organization->load('owner'),
            'role' => $role,
            'canManage' => in_array($role, ['owner', 'admin'], true),
            'teams' => $organization->teams()->with('owner')->orderBy('name')->get(),
            // Teams this person owns that aren't in any organization yet.
            'addableTeams' => $user->teamsOwned()->whereNull('organization_id')->orderBy('name')->get(),
        ];

        if ($data['canManage']) {
            $maturity = $organization->maturity();
            $rated = $maturity->filter(fn ($entry) => $entry['overall'] !== null);
            $withPrevious = $rated->filter(fn ($entry) => $entry['previousOverall'] !== null);
            $average = $rated->isNotEmpty() ? round($rated->avg('overall'), 2) : null;
            $previous = $withPrevious->isNotEmpty() ? round($withPrevious->avg('previousOverall'), 2) : null;
            $diff = $average !== null && $previous !== null ? round($average - $previous, 2) : null;
            $practiceAverages = app(TeamMaturityService::class)->orgCategoryAverages($rated)->sortKeys();

            $data += [
                'maturity' => $maturity->sortBy(fn ($entry) => $entry['overall'] ?? 99)->values(),
                'ratedCount' => $rated->count(),
                'average' => $average,
                'trend' => $diff === null ? null : ($diff > 0.05 ? 'up' : ($diff < -0.05 ? 'down' : 'flat')),
                'practiceAverages' => $practiceAverages,
                'members' => $organization->members()->orderBy('name')->get(),
                'invitations' => $organization->pendingInvitations()->latest()->get(),
            ];
        }

        return view('dashboard.user.organizations.show', $data);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        abort_unless($organization->canManage(auth()->user()), 403);

        $organization->update($this->validateDetails($request));

        return back()->with('success', 'Organization details saved.');
    }

    public function destroy(Organization $organization): RedirectResponse
    {
        abort_unless($organization->isOwner(auth()->user()), 403);

        $name = $organization->name;
        $organization->delete(); // teams stay, just without an organization

        return redirect()->route('user.organizations.index')
            ->with('success', "{$name} was deleted. Its teams and their results are unchanged.");
    }

    // ---- People ----

    public function invite(Request $request, Organization $organization): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($organization->canManage($user), 403);

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            // Only the owner can make admins.
            'role' => ['required', Rule::in($organization->isOwner($user) ? array_keys(Organization::ROLES) : ['member'])],
        ]);
        $email = strtolower($validated['email']);

        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing && $organization->hasMember($existing)) {
            return back()->with('info', "{$existing->name} is already in {$organization->name}.");
        }
        if ($organization->pendingInvitations()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->with('info', 'An invitation is already waiting for that email address.');
        }

        $invitation = $organization->invitations()->create([
            'email' => $email,
            'role' => $validated['role'],
            'code' => Str::random(40),
            'created_by' => $user->id,
            'expires_at' => now()->addDays(14),
        ]);

        $inviteOnly = (bool) Setting::get('invite_only');
        $url = $existing
            ? route('user.organizations.invitations.show', $invitation->code)
            : route('register', array_filter(['invite_code' => $inviteOnly ? $user->invite_code : null]));

        Mail::to($email)->queue(new OrganizationInvite(
            organizationName: $organization->name,
            role: Organization::ROLES[$validated['role']],
            url: $url,
            registered: (bool) $existing,
            inviteOnly: $inviteOnly,
        ));

        return back()->with('success', "Invitation sent to {$email}. It's valid for 14 days.");
    }

    public function revokeInvitation(Organization $organization, OrganizationInvitation $invitation): RedirectResponse
    {
        abort_unless($organization->canManage(auth()->user()) && $invitation->organization_id === $organization->id, 403);

        $invitation->delete();

        return back()->with('success', 'Invitation cancelled.');
    }

    /** Emails link here (GET); accepting happens on the Organizations page. */
    public function showInvitation(string $code): RedirectResponse
    {
        $invitation = OrganizationInvitation::with('organization')->where('code', $code)->first();

        if (! $invitation || $invitation->isExpired()) {
            return redirect()->route('user.organizations.index')
                ->with('error', 'This invitation has expired or is no longer valid. Ask for a new one.');
        }
        if (strcasecmp($invitation->email, auth()->user()->email) !== 0) {
            return redirect()->route('user.organizations.index')
                ->with('error', 'This invitation was sent to a different email address. Log in with that address to accept it.');
        }

        return redirect()->route('user.organizations.index')
            ->with('info', "You've been invited to join {$invitation->organization->name}. Accept or decline below.");
    }

    public function acceptInvitation(string $code): RedirectResponse
    {
        $user = auth()->user();
        $invitation = OrganizationInvitation::pendingFor($user->email)->where('code', $code)->firstOrFail();
        $organization = $invitation->organization;

        if (! $organization->hasMember($user)) {
            $organization->members()->attach($user->id, ['role' => $invitation->role]);
        }
        $invitation->delete();

        return redirect()->route('user.organizations.show', $organization)
            ->with('success', "You've joined {$organization->name}.");
    }

    public function declineInvitation(string $code): RedirectResponse
    {
        OrganizationInvitation::pendingFor(auth()->user()->email)->where('code', $code)->firstOrFail()->delete();

        return redirect()->route('user.organizations.index')->with('info', 'Invitation declined.');
    }

    public function updateMemberRole(Request $request, Organization $organization, User $member): RedirectResponse
    {
        abort_unless($organization->isOwner(auth()->user()), 403);
        abort_unless($organization->members()->where('users.id', $member->id)->exists(), 404);

        $validated = $request->validate(['role' => ['required', Rule::in(array_keys(Organization::ROLES))]]);
        $organization->members()->updateExistingPivot($member->id, ['role' => $validated['role']]);

        return back()->with('success', "{$member->name} is now ".($validated['role'] === 'admin' ? 'an admin.' : 'a member.'));
    }

    public function removeMember(Organization $organization, User $member): RedirectResponse
    {
        $user = auth()->user();
        $memberRole = $organization->roleOf($member);
        abort_unless(in_array($memberRole, ['admin', 'member'], true), 404);
        // Owner removes anyone; admins remove members only.
        abort_unless($organization->isOwner($user) || ($organization->canManage($user) && $memberRole === 'member'), 403);

        $this->detachMember($organization, $member);

        return back()->with('success', "{$member->name} was removed from {$organization->name}. Their teams left with them.");
    }

    public function leave(Organization $organization): RedirectResponse
    {
        $user = auth()->user();
        abort_if($organization->isOwner($user), 403, "The owner can't leave. Delete the organization instead.");
        abort_unless($organization->hasMember($user), 404);

        $this->detachMember($organization, $user);

        return redirect()->route('user.organizations.index')
            ->with('success', "You left {$organization->name}. Your teams left with you.");
    }

    /** Teams belong to their owner, so they leave the organization with them. */
    private function detachMember(Organization $organization, User $member): void
    {
        DB::transaction(function () use ($organization, $member) {
            $organization->members()->detach($member->id);
            $organization->teams()->where('owner_id', $member->id)->get()
                ->each(fn (Team $team) => $team->moveToOrganization(null));
        });
    }

    // ---- Teams ----

    public function addTeam(Request $request, Organization $organization): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($organization->hasMember($user), 403);

        $validated = $request->validate(['team_id' => 'required|integer']);
        $team = Team::where('id', $validated['team_id'])->where('owner_id', $user->id)->firstOrFail();

        if ($team->organization_id && $team->organization_id !== $organization->id) {
            return back()->with('error', "{$team->name} is already in another organization. Remove it there first.");
        }

        $team->moveToOrganization($organization->id);

        return back()->with('success', "{$team->name} is now part of {$organization->name}.");
    }

    public function removeTeam(Organization $organization, Team $team): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($team->organization_id === $organization->id, 404);
        abort_unless($organization->canManage($user) || $team->owner_id === $user->id, 403);

        $team->moveToOrganization(null);

        return back()->with('success', "{$team->name} was removed from {$organization->name}.");
    }

    private function limitMessage(): string
    {
        $limit = auth()->user()->organizationLimit();

        return $limit === 0
            ? "Your plan doesn't include creating organizations. Upgrade on the Billing page, or ask someone to invite you to theirs."
            : "You've reached your plan's limit of {$limit} ".str('organization')->plural($limit).'. Upgrade on the Billing page to create more.';
    }

    private function validateDetails(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
        ]);
    }
}
