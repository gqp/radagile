<?php

namespace App\Services\Api;

use App\Models\Assessment;
use App\Models\Organization;
use App\Models\Team;
use App\Services\TeamMaturityService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * What the reporting API returns for an organization: the same team
 * averages as the organization dashboard. Never individual people's
 * scores, names, emails or comments.
 *
 * Scores are 0-4, rounded to 2 places. "closed_at" is when a closed
 * assessment was last updated (i.e. closed), as the app shows it.
 */
class OrganizationReport
{
    public function __construct(private TeamMaturityService $maturity) {}

    public function organization(Organization $organization): array
    {
        $entries = $organization->maturity();
        $rated = $entries->filter(fn ($e) => $e['overall'] !== null);
        $withPrevious = $rated->filter(fn ($e) => $e['previousOverall'] !== null);
        $average = $rated->isNotEmpty() ? round($rated->avg('overall'), 2) : null;
        $previous = $withPrevious->isNotEmpty() ? round($withPrevious->avg('previousOverall'), 2) : null;

        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'description' => $organization->description,
            'teams' => $entries->count(),
            'teams_with_results' => $rated->count(),
            'average' => $average,
            'previous_average' => $previous,
            'trend' => $this->trend($average, $previous),
            'practices' => $this->maturity->orgCategoryAverages($rated)->sortKeys()
                ->map(fn ($score, $name) => ['name' => $name, 'average' => $score])->values()->all(),
        ];
    }

    /** @return list<array> every team in the organization, by name */
    public function teams(Organization $organization): array
    {
        return $organization->maturity()->map(fn ($entry) => $this->teamSummary($entry))->values()->all();
    }

    public function team(Organization $organization, Team $team): array
    {
        $entry = $organization->maturity()->first(fn ($e) => $e['team']->id === $team->id);

        $history = $this->closedAssessments($team)->sortBy('updated_at')->values()
            ->map(fn (Assessment $a) => [
                'assessment_id' => $a->id,
                'title' => $a->title,
                'closed_at' => $a->updated_at->toIso8601String(),
                'overall' => $this->overall($a, 'member'),
            ])->filter(fn ($point) => $point['overall'] !== null)->values()->all();

        return [...$this->teamSummary($entry), 'history' => $history];
    }

    /** Closed assessments, newest first, 25 per page. */
    public function assessments(Team $team): LengthAwarePaginator
    {
        return Assessment::where('team_id', $team->id)->where('status', 'closed')
            ->with(['responses.question.category', 'results'])
            ->orderByDesc('updated_at')
            ->paginate(25)
            ->through(fn (Assessment $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'closed_at' => $a->updated_at->toIso8601String(),
                'overall' => $this->overall($a, 'member'),
                'evaluator_overall' => $this->overall($a, 'external'),
                'respondents' => $a->responses->where('respondent_type', 'member')->pluck('user_id')->unique()->count(),
                'evaluators' => $a->responses->where('respondent_type', 'external')->pluck('user_id')->unique()->count(),
                'practices' => $this->practiceAverages($a),
            ]);
    }

    private function teamSummary(array $entry): array
    {
        /** @var Team $team */
        $team = $entry['team'];
        $assessment = $entry['assessment'];

        return [
            'id' => $team->id,
            'name' => $team->name,
            'framework' => $team->framework?->name,
            'domain' => $team->domain?->name,
            'latest' => $assessment ? [
                'assessment_id' => $assessment->id,
                'title' => $assessment->title,
                'closed_at' => $assessment->updated_at->toIso8601String(),
                'overall' => $entry['overall'],
                'previous_overall' => $entry['previousOverall'],
                'trend' => $entry['trend'],
                'participation_percent' => $entry['participation'],
                'weakest_practice' => $entry['weakestCategory']['name'] ?? null,
                'practices' => collect($entry['categories'])->zip($entry['scores'])
                    ->map(fn ($pair) => ['name' => $pair[0], 'average' => $pair[1]])->values()->all(),
                'is_stale' => $entry['isStale'],
            ] : null,
        ];
    }

    private function closedAssessments(Team $team): Collection
    {
        return Assessment::where('team_id', $team->id)->where('status', 'closed')->with('results')->get();
    }

    private function overall(Assessment $assessment, string $type): ?float
    {
        $avg = $assessment->results->where('respondent_type', $type)->avg('overall_score');

        return $avg !== null ? round($avg, 2) : null;
    }

    private function practiceAverages(Assessment $assessment): array
    {
        $byType = fn (string $type) => $assessment->responses->where('respondent_type', $type)
            ->groupBy(fn ($r) => $r->question?->category?->name ?? 'Other')
            ->map(fn ($rs) => round($rs->avg('score'), 2));
        $team = $byType('member');
        $external = $byType('external');

        return $team->keys()->merge($external->keys())->unique()->sort()->values()
            ->map(fn ($name) => ['name' => $name, 'team_average' => $team[$name] ?? null, 'evaluator_average' => $external[$name] ?? null])
            ->all();
    }

    private function trend(?float $now, ?float $before): ?string
    {
        if ($now === null || $before === null) {
            return null;
        }
        $diff = round($now - $before, 2);

        return $diff > 0.05 ? 'up' : ($diff < -0.05 ? 'down' : 'flat');
    }
}
