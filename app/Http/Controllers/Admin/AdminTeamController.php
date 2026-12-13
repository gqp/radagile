<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\Searchable;
use App\Http\Controllers\Concerns\Sortable;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamDomain;
use App\Models\TeamFramework;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminTeamController extends Controller
{
    use Searchable, Sortable;

    /**
     * Display a listing of all teams.
     */
    public function index()
    {
        $query = Team::with(['owner', 'members', 'domain', 'framework', 'organization:id,name']);
        $this->applySearch($query, ['name', 'description', 'owner.name']);
        $this->applySort($query, ['name', 'created_at'], 'created_at', 'desc');
        $teams = $query->paginate(15)->withQueryString();

        if (request()->ajax()) {
            return view('dashboard.admin.teams._results', compact('teams'));
        }

        $teamDomains = TeamDomain::cached();
        $teamFrameworks = TeamFramework::cached();

        return view('dashboard.admin.teams.index', compact('teams', 'teamDomains', 'teamFrameworks'));
    }

    /**
     * Show the form to create a new team.
     */
    public function create()
    {
        $users = User::all(); // List all registered users
        $teamDomains = TeamDomain::cached(); // Retrieve all team domains
        $teamFrameworks = TeamFramework::cached(); // Retrieve all team frameworks

        return view('dashboard.admin.teams.create', compact('users', 'teamDomains', 'teamFrameworks'));
    }

    /**
     * Store a newly created team in the database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(Team::TYPES))],
            'team_framework' => 'required|exists:team_frameworks,id',
            'practices' => 'nullable|array',
            'practices.*' => 'integer|exists:question_categories,id',
            'team_domain_id' => 'required|exists:team_domains,id',
            'description' => 'nullable|string',
            'owner_id' => 'required|exists:users,id',
        ]);

        // Create the team
        $team = Team::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'team_framework_id' => $validated['team_framework'],
            'team_domain_id' => $validated['team_domain_id'],
            'description' => $validated['description'] ?? null,
            'owner_id' => $validated['owner_id'],
        ]);

        $team->syncPractices($validated['practices'] ?? null);

        // Members are added from the team's page (Add Member).
        return redirect()
            ->route('admin.teams.show', $team)
            ->with('success', 'Team created. Use Add Member to add people to it.');
    }

    public function show($id)
    {
        $team = Team::with(['owner', 'members', 'domain', 'framework', 'organization', 'assessments.questions', 'assessments.results'])->findOrFail($id);

        return view('dashboard.admin.teams.show', compact('team'));
    }

    public function edit($id)
    {
        // Fetch the team by its ID
        $team = Team::findOrFail($id);

        // Fetch any additional data you need for the edit form
        $teamDomains = TeamDomain::cached(); // Assuming you have TeamDomain models
        $teamFrameworks = TeamFramework::cached(); // Assuming you have TeamFramework models

        // Fetch users for assigning owner or members
        $users = User::all(); // Adjust this based on your filtering logic

        return view('dashboard.admin.teams.edit', compact('team', 'teamDomains', 'teamFrameworks', 'users'));
    }

    /**
     * Update an existing team.
     */
    public function update(Request $request, $id)
    {
        $team = Team::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => ['required', Rule::in(array_keys(Team::TYPES))],
            'team_domain_id' => 'required|exists:team_domains,id',
            'team_framework_id' => 'required|exists:team_frameworks,id',
            'owner_id' => 'required|exists:users,id',
            'practices' => 'nullable|array',
            'practices.*' => 'integer|exists:question_categories,id',
            'team_members' => 'nullable|array',
            'team_members.*' => 'exists:users,id',
            'organization_id' => 'nullable|integer|exists:organizations,id',
        ]);

        $team->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'team_domain_id' => $validated['team_domain_id'],
            'team_framework_id' => $validated['team_framework_id'],
            'owner_id' => $validated['owner_id'],
            'open_to_join_requests' => $request->boolean('open_to_join_requests'),
        ]);

        $team->syncPractices($validated['practices'] ?? null);

        $team->members()->sync($validated['team_members'] ?? []);

        // Teams belong to their owner, so the owner must be in the team's organization.
        if ($request->has('organization_id')) {
            $organizationId = $validated['organization_id'] ?? null;
            if ($organizationId !== $team->organization_id) {
                $team->moveToOrganization($organizationId);
            }
        }
        if ($team->organization && ! $team->organization->hasMember($team->owner()->first())) {
            $team->organization->members()->attach($team->owner_id, ['role' => 'member']);
        }

        return redirect()
            ->route('admin.teams.index')
            ->with('success', 'Team updated successfully!');
    }

    /**
     * Delete a team.
     */
    public function destroy($id)
    {
        $team = Team::findOrFail($id);
        $team->delete();

        return redirect()
            ->route('admin.teams.index')
            ->with('success', 'Team deleted successfully!');
    }
}
