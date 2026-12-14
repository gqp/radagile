<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\OrganizationApiKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * An organization's reporting API page: keys (owner and admins only) and the
 * endpoint reference. A new key is shown once, right after it's created.
 */
class OrganizationApiKeyController extends Controller
{
    public function index(Organization $organization): Response
    {
        $user = auth()->user();
        abort_unless($organization->canManage($user), 403);

        // no-store: the page can show a freshly created key.
        return response()->view('dashboard.user.organizations.api', [
            'organization' => $organization,
            'keys' => $organization->apiKeys()->with('createdBy:id,name')->latest()->get(),
            'planAllows' => $organization->owner->planHasFeature('api-access'),
            'firstTeam' => $organization->teams()->orderBy('name')->first(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, Organization $organization): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($organization->canManage($user), 403);

        if (! $organization->owner->planHasFeature('api-access')) {
            return back()->with('error', "This organization's plan doesn't include API access.");
        }
        if ($organization->apiKeys()->count() >= OrganizationApiKey::MAX_PER_ORGANIZATION) {
            return back()->with('error', 'An organization can have up to '.OrganizationApiKey::MAX_PER_ORGANIZATION.' keys. Revoke one you no longer use first.');
        }

        $validated = $request->validate(['name' => 'required|string|max:100']);
        [, $plain] = OrganizationApiKey::generate($organization, $validated['name'], $user);

        // Shown once, on the next page load only.
        return redirect()->route('user.organizations.api', $organization)
            ->with('newApiKey', $plain)
            ->with('success', "Key \"{$validated['name']}\" created. Copy it now: it won't be shown again.");
    }

    public function destroy(Organization $organization, OrganizationApiKey $key): RedirectResponse
    {
        abort_unless($organization->canManage(auth()->user()) && $key->organization_id === $organization->id, 403);

        $key->delete();

        return back()->with('success', "Key \"{$key->name}\" revoked. Anything using it stops working straight away.");
    }
}
