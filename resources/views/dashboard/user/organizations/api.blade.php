@extends('layouts.app')

@section('content')
@php
    $base = url('/api/v1');
    $teamId = $firstTeam?->id ?? 123;
@endphp
<div class="container py-4" style="max-width: 980px">
    @include('dashboard.user.organizations._alerts')

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h2 class="mb-1">Reporting API</h2>
            <p class="text-body-secondary mb-0">Pull {{ $organization->name }}'s team averages into Power BI, Excel, Tableau or your own scripts. Read-only.</p>
        </div>
        <a href="{{ route('user.organizations.show', $organization) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> {{ $organization->name }}</a>
    </div>

    <div class="alert alert-secondary small">
        <i class="bi bi-shield-lock"></i> The API returns exactly what the organization dashboard shows: team averages, trends and participation.
        Never individual people's scores, names, email addresses or comments.
    </div>

    @if (session('newApiKey'))
        <div class="card border-success shadow-sm mb-4" data-testid="new-api-key">
            <div class="card-body">
                <strong>Your new key</strong>
                <p class="small text-body-secondary mb-2">Copy it now and keep it somewhere safe, like a password manager. It won't be shown again.</p>
                <div class="input-group">
                    <input type="text" class="form-control font-monospace" id="new-api-key" value="{{ session('newApiKey') }}" readonly aria-label="New API key">
                    <button class="btn btn-success" type="button" id="copy-api-key"><i class="bi bi-clipboard"></i> Copy</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Keys --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong><i class="bi bi-key"></i> Keys</strong>
            <span class="small text-body-secondary">{{ $keys->count() }} of {{ \App\Models\OrganizationApiKey::MAX_PER_ORGANIZATION }}</span>
        </div>
        @if ($keys->isNotEmpty())
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Name</th><th>Key</th><th>Created</th><th>Last used</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($keys as $key)
                            <tr>
                                <td class="fw-semibold">{{ $key->name }}</td>
                                <td class="font-monospace small">{{ $key->prefix }}…</td>
                                <td class="small text-body-secondary">{{ $key->created_at->format('M j, Y') }}@if ($key->createdBy) by {{ $key->createdBy->name }}@endif</td>
                                <td class="small text-body-secondary">{{ $key->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('user.organizations.api.keys.destroy', [$organization, $key]) }}" onsubmit="return confirm('Revoke {{ e(addslashes($key->name)) }}? Anything using it stops working straight away.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm">Revoke</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="card-footer">
            @if ($planAllows)
                <form method="POST" action="{{ route('user.organizations.api.keys.store', $organization) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-sm">
                        <label for="key-name" class="form-label small fw-semibold mb-1">New key name</label>
                        <input type="text" name="name" id="key-name" class="form-control form-control-sm" maxlength="100" required placeholder="e.g. Power BI dashboard">
                    </div>
                    <div class="col-sm-auto"><button class="btn btn-primary btn-sm">Create key</button></div>
                </form>
                <div class="form-text">Anyone with a key can read this organization's report, so name each key after where it's used and revoke keys you no longer need.</div>
            @else
                <p class="small mb-0">This organization's plan doesn't include API access. The owner can upgrade on the Billing page.</p>
            @endif
        </div>
    </div>

    {{-- Reference --}}
    <div class="card shadow-sm">
        <div class="card-header"><strong><i class="bi bi-book"></i> How to use it</strong></div>
        <div class="card-body api-docs">
            <h3 class="h6">Base URL and sign-in</h3>
            <p class="small">Send every request to <code>{{ $base }}</code> with your key in the <code>Authorization</code> header. Responses are JSON. Scores are averages on the 0–4 scale.</p>
<pre class="small"><code>curl -H "Authorization: Bearer YOUR_KEY" {{ $base }}/organization</code></pre>
            <p class="small">You can make 60 requests a minute per key. Errors come back with a <code>message</code>: 401 for a missing or wrong key, 403 if the plan doesn't include the API, 404 for a team outside this organization, 429 if you go over the limit.</p>

            <h3 class="h6 mt-4">Endpoints</h3>
            <table class="table table-sm small">
                <thead><tr><th>Request</th><th>Returns</th></tr></thead>
                <tbody>
                    <tr><td><code>GET /organization</code></td><td>The organization: team counts, overall average, previous average, trend, and the average for each practice.</td></tr>
                    <tr><td><code>GET /teams</code></td><td>Every team with its framework, domain and latest results: overall, previous, trend, participation, weakest practice and each practice's average.</td></tr>
                    <tr><td><code>GET /teams/{id}</code></td><td>One team, plus <code>history</code>: its overall score for every closed assessment, oldest first.</td></tr>
                    <tr><td><code>GET /teams/{id}/assessments</code></td><td>The team's closed assessments, newest first, 25 per page (<code>?page=2</code>): team and evaluator averages overall and per practice, and how many people answered.</td></tr>
                </tbody>
            </table>

            <h3 class="h6 mt-4">Example: <code>GET /teams</code></h3>
<pre class="small"><code>{
  "data": [
    {
      "id": {{ $teamId }},
      "name": "{{ $firstTeam?->name ?? 'Payments' }}",
      "framework": "Scrum",
      "domain": "Software",
      "latest": {
        "assessment_id": 42,
        "title": "Q4 check-in",
        "closed_at": "2026-11-28T16:05:00+00:00",
        "overall": 2.6,
        "previous_overall": 2.3,
        "trend": "up",
        "participation_percent": 83,
        "weakest_practice": "Retrospectives",
        "practices": [
          { "name": "Daily Standup", "average": 3.1 },
          { "name": "Retrospectives", "average": 1.9 }
        ],
        "is_stale": false
      }
    }
  ]
}</code></pre>
            <p class="small"><code>latest</code> is <code>null</code> for a team with no closed assessment yet. <code>trend</code> is <code>up</code>, <code>down</code>, <code>flat</code> or <code>null</code>. <code>is_stale</code> means the latest assessment closed over 90 days ago.</p>

            <h3 class="h6 mt-4">Power BI or Excel</h3>
            <p class="small mb-0">Choose <em>Get data → From Web → Advanced</em>, enter <code>{{ $base }}/teams</code> as the URL, and add a header named <code>Authorization</code> with the value <code>Bearer YOUR_KEY</code>. Then expand the <code>data</code> list into a table.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('copy-api-key')?.addEventListener('click', function () {
        const input = document.getElementById('new-api-key');
        navigator.clipboard.writeText(input.value).then(() => {
            this.innerHTML = '<i class="bi bi-check2"></i> Copied';
        }, () => { input.select(); });
    });
</script>
@endpush
