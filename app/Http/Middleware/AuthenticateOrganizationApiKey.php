<?php

namespace App\Http\Middleware;

use App\Models\OrganizationApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reporting API: "Authorization: Bearer rad_…" must be a key whose
 * organization's owner is on a plan with the "api-access" feature. Puts the
 * key and its organization on the request as attributes.
 */
class AuthenticateOrganizationApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = OrganizationApiKey::findByPlain((string) $request->bearerToken());

        if (! $key) {
            return response()->json(['message' => 'Missing or invalid API key. Send it as "Authorization: Bearer <key>".'], 401);
        }

        if (! $key->organization->owner->planHasFeature('api-access')) {
            return response()->json(['message' => "This organization's plan doesn't include API access."], 403);
        }

        // Record use at most once a minute.
        if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinute())) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        $request->attributes->set('apiKey', $key);
        $request->attributes->set('organization', $key->organization);

        return $next($request);
    }
}
