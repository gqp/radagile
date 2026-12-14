<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Team;
use App\Services\Api\OrganizationReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only reporting API (/api/v1), authenticated by an organization API
 * key (AuthenticateOrganizationApiKey). Every response covers only the
 * key's organization. Documented on the organization's API page.
 */
class OrganizationReportController extends Controller
{
    public function __construct(private OrganizationReport $report) {}

    public function organization(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->report->organization($this->org($request))]);
    }

    public function teams(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->report->teams($this->org($request))]);
    }

    public function team(Request $request, int $team): JsonResponse
    {
        $organization = $this->org($request);

        return response()->json(['data' => $this->report->team($organization, $this->teamIn($organization, $team))]);
    }

    public function assessments(Request $request, int $team): JsonResponse
    {
        $organization = $this->org($request);

        return response()->json($this->report->assessments($this->teamIn($organization, $team)));
    }

    private function org(Request $request): Organization
    {
        return $request->attributes->get('organization');
    }

    /** Teams outside the key's organization are reported as not found. */
    private function teamIn(Organization $organization, int $id): Team
    {
        $team = $organization->teams()->find($id);
        abort_unless($team, 404, 'No team with that id in this organization.');

        return $team;
    }
}
