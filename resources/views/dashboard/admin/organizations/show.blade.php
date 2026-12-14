@extends('layouts.app')

@section('content')
<div class="container py-4">
    @include('dashboard.user.organizations._alerts')

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <h4 class="mb-1"><i class="bi bi-buildings"></i> {{ $organization->name }}</h4>
            @if ($organization->description)<p class="text-body-secondary mb-0">{{ $organization->description }}</p>@endif
            <p class="small text-body-secondary mb-0">Owner: {{ $organization->owner?->name }} ({{ $organization->owner?->email }}) · created {{ $organization->created_at->format('M j, Y') }} · {{ $organization->apiKeys()->count() }} API {{ Str::plural('key', $organization->apiKeys()->count()) }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.organizations.edit', $organization) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i> Edit</a>
            <form method="POST" action="{{ route('admin.organizations.destroy', $organization) }}" onsubmit="return confirm('Delete this organization? Its teams and results are kept.')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between">
                    <strong>Teams ({{ $maturity->count() }})</strong>
                    <span class="small text-body-secondary">Average: {{ $benchmark ? number_format($benchmark['overall'], 1).' / 4' : 'needs 2 teams with results' }}</span>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($maturity as $entry)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="{{ route('admin.teams.show', $entry['team']) }}">{{ $entry['team']->name }}</a>
                            <span class="small text-body-secondary">{{ $entry['overall'] !== null ? number_format($entry['overall'], 1).' / 4' : 'No results yet' }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-body-secondary">No teams yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header"><strong>People ({{ $organization->members->count() + 1 }})</strong></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $organization->owner?->name }}</span><span class="badge text-bg-primary">Owner</span></li>
                    @foreach ($organization->members->sortBy('name') as $member)
                        <li class="list-group-item d-flex justify-content-between"><span>{{ $member->name }}</span><span class="badge text-bg-secondary">{{ \App\Models\Organization::ROLES[$member->pivot->role] ?? $member->pivot->role }}</span></li>
                    @endforeach
                    @foreach ($invitations as $invitation)
                        <li class="list-group-item d-flex justify-content-between text-body-secondary"><span>{{ $invitation->email }}</span><span class="small">invited</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
