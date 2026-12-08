@extends('layouts.app')

@section('content')
@include('layouts.partials.navbar')
<div class="container mt-4" style="max-width: 720px;">

    @include('dashboard.admin.teams.members._alerts')

    <a href="{{ route('admin.teams.show', $team) }}" class="text-decoration-none small">
        <i class="bi bi-arrow-left"></i> Back to {{ $team->name }}
    </a>
    <h2 class="mt-2 mb-4">Add a member to {{ $team->name }}</h2>

    <div class="card shadow-sm">
        <div class="card-body">
            @if ($users->isEmpty())
                <p class="text-muted mb-0">Everyone is already a member of this team.</p>
            @else
                <form method="POST" action="{{ route('admin.teams.members.store', $team) }}">
                    @csrf

                    <div class="mb-3">
                        <label for="user_id" class="form-label">Person</label>
                        <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id" required>
                            <option value="">Choose someone…</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                                    {{ $user->name }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    @include('dashboard.admin.teams.members._role-select', ['selected' => old('role', $roles->firstWhere('is_default', true)?->slug)])

                    <p class="form-text">They're added straight away; no invitation is sent.</p>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Add member</button>
                        <a href="{{ route('admin.teams.show', $team) }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
