@extends('layouts.app')

@section('content')
<div class="container py-4">
    @include('dashboard.user.organizations._alerts')

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-1">Organizations</h2>
            <p class="text-body-secondary mb-0">Group your teams to see how they're maturing side by side. Optional: teams work fine on their own.</p>
        </div>
        @if ($canCreate)
            <a href="{{ route('user.organizations.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New organization</a>
        @else
            <a href="{{ route('billing.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-up-circle"></i> Upgrade to create one</a>
        @endif
    </div>
    @unless ($canCreate)
        <p class="small text-body-secondary">
            {{ $limit === 0 ? "Your plan doesn't include creating organizations." : "You've used your plan's {$limit} ".Str::plural('organization', $limit).'.' }}
            You can still join organizations other people invite you to.
        </p>
    @endunless

    @if ($invitations->isNotEmpty())
        <div class="card shadow-sm mb-4 border-primary">
            <div class="card-header"><strong><i class="bi bi-envelope-open"></i> Invitations</strong></div>
            <ul class="list-group list-group-flush">
                @foreach ($invitations as $invitation)
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            Join <strong>{{ $invitation->organization->name }}</strong> as {{ $invitation->role === 'admin' ? 'an admin' : 'a member' }}
                            @if ($invitation->expires_at)<span class="text-body-secondary small ms-1">expires {{ $invitation->expires_at->diffForHumans() }}</span>@endif
                        </span>
                        <span class="d-flex gap-2">
                            <form method="POST" action="{{ route('user.organizations.invitations.accept', $invitation->code) }}">@csrf
                                <button class="btn btn-success btn-sm">Accept</button>
                            </form>
                            <form method="POST" action="{{ route('user.organizations.invitations.decline', $invitation->code) }}">@csrf
                                <button class="btn btn-outline-secondary btn-sm">Decline</button>
                            </form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($organizations as $organization)
        @if ($loop->first)<div class="row g-3">@endif
        @php $role = $organization->roleOf(auth()->user()); @endphp
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('user.organizations.show', $organization) }}" class="card shadow-sm h-100 text-decoration-none text-reset">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <h5 class="card-title mb-1">{{ $organization->name }}</h5>
                        <span class="badge text-bg-secondary">{{ ucfirst($role) }}</span>
                    </div>
                    @if ($organization->description)<p class="small text-body-secondary mb-2">{{ Str::limit($organization->description, 120) }}</p>@endif
                    <div class="small text-body-secondary">
                        {{ $organization->teams_count }} {{ Str::plural('team', $organization->teams_count) }} ·
                        {{ $organization->members_count + 1 }} {{ Str::plural('person', $organization->members_count + 1) }}
                    </div>
                </div>
            </a>
        </div>
        @if ($loop->last)</div>@endif
    @empty
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-buildings fs-1 text-body-secondary"></i>
                <h5 class="mt-3">No organizations yet</h5>
                <p class="text-body-secondary mb-3">Running several teams? Create an organization to compare them in one dashboard.<br>Only team averages are shared, never anyone's individual answers.</p>
                @if ($canCreate)
                    <a href="{{ route('user.organizations.create') }}" class="btn btn-primary">Create an organization</a>
                @else
                    <a href="{{ route('billing.index') }}" class="btn btn-primary">See plans</a>
                @endif
            </div>
        </div>
    @endforelse
</div>
@endsection
