@extends('layouts.app')

@section('content')
@include('layouts.partials.navbar')
<div class="container mt-4" style="max-width: 720px;">

    @include('dashboard.admin.teams.members._alerts')

    <a href="{{ route('admin.teams.show', $team) }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left"></i> Back to {{ $team->name }}
    </a>
    <h2 class="mt-2 mb-1">{{ $member->name }}</h2>
    <p class="text-muted mb-4">
        {{ $member->email }} · member of {{ $team->name }}
        @if ($member->pivot->created_at) since {{ $member->pivot->created_at->format('d M Y') }} @endif
    </p>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light"><strong>Role</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.teams.members.update', [$team, $member->id]) }}">
                @csrf
                @method('PUT')

                @include('dashboard.admin.teams.members._role-select', ['selected' => old('role', $member->pivot->role)])

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save role</button>
                    <a href="{{ route('admin.teams.show', $team) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-danger-subtle shadow-sm">
        <div class="card-header bg-light"><strong>Remove from team</strong></div>
        <div class="card-body">
            @if ($member->id === $team->owner_id)
                <p class="text-muted mb-0">{{ $member->name }} owns this team, so they can't be removed from it.</p>
            @else
                <p class="mb-3">{{ $member->name }} will lose access to this team. Their past assessment responses are kept.</p>
                <form method="POST" action="{{ route('admin.teams.members.destroy', [$team, $member->id]) }}"
                      onsubmit="return confirm('Remove {{ e(addslashes($member->name)) }} from {{ e(addslashes($team->name)) }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">Remove from team</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
