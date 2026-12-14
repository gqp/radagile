@extends('layouts.app')

@section('content')
@php
    $scoreClass = fn ($score) => $score === null ? 'text-bg-secondary' : ($score >= 3 ? 'text-bg-success' : ($score >= 2 ? 'text-bg-warning' : 'text-bg-danger'));
    $trendIcon = fn ($trend) => match ($trend) {
        'up' => '<i class="bi bi-arrow-up text-success" title="Up since the previous assessment"></i>',
        'down' => '<i class="bi bi-arrow-down text-danger" title="Down since the previous assessment"></i>',
        'flat' => '<i class="bi bi-arrow-right text-body-secondary" title="About the same as the previous assessment"></i>',
        default => '',
    };
@endphp
<div class="container py-4">
    @include('dashboard.user.organizations._alerts')

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <h2 class="mb-1">{{ $organization->name }} <span class="badge text-bg-secondary fs-6 align-middle">{{ ucfirst($role) }}</span></h2>
            @if ($organization->description)<p class="text-body-secondary mb-0">{{ $organization->description }}</p>@endif
        </div>
        <div class="d-flex gap-2">
            @if ($canManage)
                <a href="{{ route('user.organizations.api', $organization) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-code-slash"></i> Reporting API</a>
            @endif
            <a href="{{ route('user.organizations.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Organizations</a>
        </div>
    </div>

    @if ($canManage)
        {{-- ── Dashboard (owner and admins) ── --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm h-100 text-center">
                    <div class="card-body">
                        <div class="display-6 fw-bold">{{ $average !== null ? number_format($average, 1) : '—' }}<small class="fs-6">/4</small> {!! $trendIcon($trend) !!}</div>
                        <div class="small text-body-secondary">Organization average</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm h-100 text-center">
                    <div class="card-body">
                        <div class="display-6 fw-bold">{{ $ratedCount }}<small class="fs-6"> of {{ $teams->count() }}</small></div>
                        <div class="small text-body-secondary">Teams with results</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm h-100 text-center">
                    <div class="card-body">
                        <div class="display-6 fw-bold">{{ $members->count() + 1 }}</div>
                        <div class="small text-body-secondary">People in the organization</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header"><strong><i class="bi bi-bullseye"></i> Practices across teams</strong></div>
                    <div class="card-body">
                        @if ($practiceAverages->isEmpty())
                            <p class="text-body-secondary mb-0">Practice averages appear once a team closes an assessment.</p>
                        @else
                            <canvas id="org-practices" height="300"
                                    data-categories="{{ json_encode($practiceAverages->keys()) }}"
                                    data-scores="{{ json_encode($practiceAverages->values()) }}"
                                    aria-label="Average score per practice across the organization's teams" role="img"></canvas>
                            <ul class="list-unstyled small mt-3 mb-0">
                                @foreach ($practiceAverages->sort() as $practice => $score)
                                    <li class="d-flex justify-content-between py-1 border-bottom">
                                        <span>{{ $practice }}</span>
                                        <span class="badge {{ $scoreClass($score) }}">{{ number_format($score, 1) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong><i class="bi bi-people"></i> Teams</strong>
                        <span class="small text-body-secondary">Lowest scores first</span>
                    </div>
                    @if ($maturity->isEmpty())
                        <div class="card-body text-body-secondary">No teams yet. Add one of yours below, or ask members to add theirs.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr><th>Team</th><th class="text-center">Score</th><th>Weakest practice</th><th class="text-center">Took part</th><th></th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($maturity as $entry)
                                        @php $team = $entry['team']; @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $team->name }}</div>
                                                <div class="small text-body-secondary">
                                                    {{ $team->framework?->name }}
                                                    @if ($entry['assessment']) · {{ $entry['assessment']->updated_at->format('M Y') }}@endif
                                                    @if ($entry['isStale'])<span class="badge text-bg-warning ms-1" title="Last assessed over 90 days ago">Stale</span>@endif
                                                </div>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                @if ($entry['overall'] !== null)
                                                    <span class="badge {{ $scoreClass($entry['overall']) }}">{{ number_format($entry['overall'], 1) }}</span> {!! $trendIcon($entry['trend']) !!}
                                                @else
                                                    <span class="small text-body-secondary">No results yet</span>
                                                @endif
                                            </td>
                                            <td class="small">
                                                @if ($entry['weakestCategory']){{ $entry['weakestCategory']['name'] }} ({{ number_format($entry['weakestCategory']['score'], 1) }})@else<span class="text-body-secondary">—</span>@endif
                                            </td>
                                            <td class="text-center small">{{ $entry['participation'] !== null ? $entry['participation'].'%' : '—' }}</td>
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('user.organizations.teams.remove', [$organization, $team]) }}" onsubmit="return confirm('Remove {{ e(addslashes($team->name)) }} from {{ e(addslashes($organization->name)) }}? The team and its results are unchanged.')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-link btn-sm text-danger p-0" title="Remove from organization" aria-label="Remove {{ $team->name }} from the organization"><i class="bi bi-x-circle"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <div class="card-footer small text-body-secondary">
                        <i class="bi bi-shield-lock"></i> Team averages only. Individual answers and comments stay with each team.
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- ── Member view ── --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header"><strong><i class="bi bi-people"></i> Teams in {{ $organization->name }}</strong></div>
            <ul class="list-group list-group-flush">
                @forelse ($teams as $team)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $team->name }} <span class="small text-body-secondary">· {{ $team->owner?->name }}</span></span>
                        @if ($team->owner_id === auth()->id())
                            <form method="POST" action="{{ route('user.organizations.teams.remove', [$organization, $team]) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-secondary btn-sm">Remove my team</button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">No teams yet.</li>
                @endforelse
            </ul>
            <div class="card-footer small text-body-secondary">
                Your organization's owner and admins see each team's average scores, never individual answers or comments.
                Team results compare with the organization average once {{ \App\Models\Organization::MIN_TEAMS_FOR_COMPARISON }} teams have results.
            </div>
        </div>
    @endif

    @if ($addableTeams->isNotEmpty())
        <form method="POST" action="{{ route('user.organizations.teams.add', $organization) }}" class="card shadow-sm mb-4">
            @csrf
            <div class="card-body d-flex flex-wrap align-items-end gap-2">
                <div class="flex-grow-1">
                    <label for="team_id" class="form-label fw-semibold">Add one of your teams</label>
                    <select name="team_id" id="team_id" class="form-select" required>
                        @foreach ($addableTeams as $team)<option value="{{ $team->id }}">{{ $team->name }}</option>@endforeach
                    </select>
                </div>
                <button class="btn btn-primary">Add team</button>
            </div>
        </form>
    @endif

    @if ($canManage)
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header"><strong><i class="bi bi-person-badge"></i> People</strong></div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $organization->owner->name }} <span class="small text-body-secondary">{{ $organization->owner->email }}</span></span>
                            <span class="badge text-bg-primary">Owner</span>
                        </li>
                        @foreach ($members as $member)
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span>{{ $member->name }} <span class="small text-body-secondary">{{ $member->email }}</span></span>
                                <span class="d-flex align-items-center gap-2">
                                    @if ($role === 'owner')
                                        <form method="POST" action="{{ route('user.organizations.members.update', [$organization, $member]) }}">
                                            @csrf @method('PATCH')
                                            <select name="role" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Role for {{ $member->name }}">
                                                @foreach (\App\Models\Organization::ROLES as $key => $label)
                                                    <option value="{{ $key }}" @selected($member->pivot->role === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="badge text-bg-secondary">{{ \App\Models\Organization::ROLES[$member->pivot->role] ?? $member->pivot->role }}</span>
                                    @endif
                                    @if ($role === 'owner' || $member->pivot->role === 'member')
                                        <form method="POST" action="{{ route('user.organizations.members.remove', [$organization, $member]) }}" onsubmit="return confirm('Remove {{ e(addslashes($member->name)) }}? Teams they own will leave the organization too.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-link btn-sm text-danger p-0" aria-label="Remove {{ $member->name }}"><i class="bi bi-x-circle"></i></button>
                                        </form>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                        @foreach ($invitations as $invitation)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-body-secondary">{{ $invitation->email }} <span class="small">· invited as {{ strtolower(\App\Models\Organization::ROLES[$invitation->role] ?? $invitation->role) }}</span></span>
                                <form method="POST" action="{{ route('user.organizations.invitations.revoke', [$organization, $invitation]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-secondary btn-sm">Cancel invite</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('user.organizations.invite', $organization) }}" class="card-footer">
                        @csrf
                        <div class="row g-2 align-items-end">
                            <div class="col-sm">
                                <label for="invite-email" class="form-label small fw-semibold mb-1">Invite by email</label>
                                <input type="email" name="email" id="invite-email" class="form-control form-control-sm" required placeholder="name@company.com">
                            </div>
                            <div class="col-sm-auto">
                                <label for="invite-role" class="form-label small fw-semibold mb-1">Role</label>
                                <select name="role" id="invite-role" class="form-select form-select-sm">
                                    <option value="member">Member</option>
                                    @if ($role === 'owner')<option value="admin">Admin</option>@endif
                                </select>
                            </div>
                            <div class="col-sm-auto"><button class="btn btn-primary btn-sm">Send invite</button></div>
                        </div>
                        <div class="form-text">Admins see this dashboard and manage people. Members can add their own teams.</div>
                    </form>
                </div>
            </div>
            <div class="col-lg-5">
                <form method="POST" action="{{ route('user.organizations.update', $organization) }}" class="card shadow-sm mb-3">
                    @csrf @method('PATCH')
                    <div class="card-header"><strong><i class="bi bi-gear"></i> Details</strong></div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label for="org-name" class="form-label small fw-semibold">Name</label>
                            <input type="text" name="name" id="org-name" class="form-control form-control-sm" value="{{ old('name', $organization->name) }}" maxlength="120" required>
                        </div>
                        <div class="mb-2">
                            <label for="org-description" class="form-label small fw-semibold">Description</label>
                            <textarea name="description" id="org-description" rows="2" class="form-control form-control-sm" maxlength="1000">{{ old('description', $organization->description) }}</textarea>
                        </div>
                        <button class="btn btn-outline-primary btn-sm">Save</button>
                    </div>
                </form>
                @if ($role === 'owner')
                    <form method="POST" action="{{ route('user.organizations.destroy', $organization) }}" class="card shadow-sm border-danger" onsubmit="return confirm('Delete {{ e(addslashes($organization->name)) }}? Teams and their results are kept; they just leave the organization.')">
                        @csrf @method('DELETE')
                        <div class="card-body">
                            <strong>Delete organization</strong>
                            <p class="small text-body-secondary mb-2">Teams and their results are kept. They just stop being grouped.</p>
                            <button class="btn btn-outline-danger btn-sm">Delete {{ $organization->name }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if (in_array($role, ['admin', 'member'], true))
        <form method="POST" action="{{ route('user.organizations.leave', $organization) }}" class="mt-4" onsubmit="return confirm('Leave {{ e(addslashes($organization->name)) }}? Teams you own will leave with you.')">
            @csrf
            <button class="btn btn-outline-danger btn-sm">Leave organization</button>
        </form>
    @endif
</div>
@endsection

@if ($canManage && $practiceAverages->isNotEmpty())
@push('scripts')
@include('layouts.partials.chartjs')
<script>
    (function () {
        const canvas = document.getElementById('org-practices');
        const labels = JSON.parse(canvas.dataset.categories);
        const scores = JSON.parse(canvas.dataset.scores);
        const styles = getComputedStyle(document.documentElement);
        const text = styles.getPropertyValue('--bs-body-color').trim() || '#141414';
        const grid = styles.getPropertyValue('--bs-border-color').trim() || '#ddd';
        const dataset = { label: 'Organization average', data: scores, backgroundColor: 'rgba(127, 75, 174, 0.25)', borderColor: 'rgba(127, 75, 174, 1)', pointBackgroundColor: 'rgba(127, 75, 174, 1)' };

        if (labels.length < 3) {
            new Chart(canvas, { type: 'bar', data: { labels, datasets: [dataset] }, options: { indexAxis: 'y', scales: { x: { min: 0, max: 4, ticks: { color: text } }, y: { ticks: { color: text } } }, plugins: { legend: { display: false } } } });
            return;
        }
        new Chart(canvas, {
            type: 'radar',
            data: { labels, datasets: [dataset] },
            options: {
                scales: { r: { min: 0, max: 4, ticks: { stepSize: 1, display: false }, grid: { color: grid }, angleLines: { color: grid }, pointLabels: { color: text, font: { size: 11 } } } },
                layout: { padding: 16 },
                plugins: { legend: { display: false } },
            },
        });
    })();
</script>
@endpush
@endif
