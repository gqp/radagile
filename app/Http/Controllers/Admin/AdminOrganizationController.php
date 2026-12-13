<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Admin → Teams → Organizations: list, create, rename, change owner, delete. */
class AdminOrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q'));

        $organizations = Organization::with('owner')
            ->withCount(['teams', 'members'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('dashboard.admin.organizations.index', compact('organizations', 'q'));
    }

    public function create(): View
    {
        return view('dashboard.admin.organizations.form', ['organization' => new Organization]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$details, $owner] = $this->validated($request);
        $organization = Organization::create([...$details, 'owner_id' => $owner->id]);

        return redirect()->route('admin.organizations.show', $organization)->with('success', 'Organization created.');
    }

    public function show(Organization $organization): View
    {
        $organization->load(['owner', 'members']);

        return view('dashboard.admin.organizations.show', [
            'organization' => $organization,
            'maturity' => $organization->maturity(),
            'benchmark' => $organization->benchmark(),
            'invitations' => $organization->pendingInvitations()->latest()->get(),
        ]);
    }

    public function edit(Organization $organization): View
    {
        return view('dashboard.admin.organizations.form', ['organization' => $organization->load('owner')]);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        [$details, $owner] = $this->validated($request);

        DB::transaction(function () use ($organization, $details, $owner) {
            $previousOwnerId = $organization->owner_id;
            $organization->update([...$details, 'owner_id' => $owner->id]);

            // A new owner stops being a plain member; the old owner stays on as an admin.
            if ($previousOwnerId !== $owner->id) {
                $organization->members()->detach($owner->id);
                $organization->members()->syncWithoutDetaching([$previousOwnerId => ['role' => 'admin']]);
            }
        });

        return redirect()->route('admin.organizations.show', $organization)->with('success', 'Organization saved.');
    }

    public function destroy(Organization $organization): RedirectResponse
    {
        $organization->delete();

        return redirect()->route('admin.organizations.index')
            ->with('success', "{$organization->name} was deleted. Its teams are unchanged.");
    }

    /** @return array{0: array, 1: User} */
    private function validated(Request $request): array
    {
        $details = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'owner_email' => 'required|email',
        ]);

        $owner = User::whereRaw('LOWER(email) = ?', [strtolower($details['owner_email'])])->first();
        if (! $owner) {
            throw ValidationException::withMessages(['owner_email' => 'No Radagile user has that email address.']);
        }
        unset($details['owner_email']);

        return [$details, $owner];
    }
}
