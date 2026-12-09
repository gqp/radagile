<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamMemberRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin management of a team's members. Members are users attached through
 * the `team_user` pivot (Team::members()); `{member}` in the routes is the
 * user's id. Roles are TeamMemberRole slugs (lead, member, observer, ...).
 * Unlike team owners, who invite people, admins add members directly.
 */
class AdminTeamMemberController extends Controller
{
    /**
     * Members are listed on the team's admin page.
     */
    public function index(Team $team): RedirectResponse
    {
        return redirect()->route('admin.teams.show', $team);
    }

    public function create(Team $team): View
    {
        $users = User::whereNotIn('id', $team->members()->select('users.id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('dashboard.admin.teams.members.create', [
            'team' => $team,
            'users' => $users,
            'roles' => TeamMemberRole::allOrdered(),
        ]);
    }

    public function store(Request $request, Team $team): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['required', Rule::exists('team_member_roles', 'slug')],
        ]);

        $user = User::findOrFail($validated['user_id']);

        if ($team->members()->where('users.id', $user->id)->exists()) {
            return back()->withInput()->with('error', "{$user->name} is already a member of this team.");
        }

        $team->members()->attach($user->id, ['role' => $validated['role']]);

        return redirect()->route('admin.teams.show', $team)
            ->with('success', "{$user->name} was added to the team.");
    }

    public function edit(Team $team, int $member): View
    {
        return view('dashboard.admin.teams.members.edit', [
            'team' => $team,
            'member' => $this->findMember($team, $member),
            'roles' => TeamMemberRole::allOrdered(),
        ]);
    }

    public function update(Request $request, Team $team, int $member): RedirectResponse
    {
        $user = $this->findMember($team, $member);

        $validated = $request->validate([
            'role' => ['required', Rule::exists('team_member_roles', 'slug')],
        ]);

        $pivot = ['role' => $validated['role']];
        if ($request->has('can_create_assessments')) {
            $pivot['can_create_assessments'] = $request->boolean('can_create_assessments');
        }
        $team->members()->updateExistingPivot($user->id, $pivot);

        $roleName = TeamMemberRole::where('slug', $validated['role'])->value('name');

        return redirect()->route('admin.teams.show', $team)
            ->with('success', "{$user->name}'s role was changed to {$roleName}.");
    }

    public function destroy(Team $team, int $member): RedirectResponse
    {
        $user = $this->findMember($team, $member);

        if ($user->id === $team->owner_id) {
            return back()->with('error', 'The team owner cannot be removed from the team.');
        }

        $team->members()->detach($user->id);

        return redirect()->route('admin.teams.show', $team)
            ->with('success', "{$user->name} was removed from the team.");
    }

    /**
     * The team member with this user id, with its pivot (role, joined date).
     */
    private function findMember(Team $team, int $userId): User
    {
        return $team->members()->where('users.id', $userId)->firstOrFail();
    }
}
