@extends('layouts.app')

@section('content')
<div class="container py-4" style="max-width: 720px">
    @include('dashboard.user.organizations._alerts')

    <h2 class="mb-1">New organization</h2>
    <p class="text-body-secondary">A company, department or group of clients. You'll be its owner, and you can invite admins and members next.</p>

    @php $teams = auth()->user()->teamsOwned()->whereNull('organization_id')->orderBy('name')->get(); @endphp
    <form method="POST" action="{{ route('user.organizations.store') }}" class="card shadow-sm">
        @csrf
        <div class="card-body">
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="120" required autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="description" class="form-label fw-semibold">Description</label>
                <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror" maxlength="1000">{{ old('description') }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @if ($teams->isNotEmpty())
                <fieldset class="mb-0">
                    <legend class="form-label fw-semibold fs-6">Add your teams</legend>
                    @foreach ($teams as $team)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="teams[]" value="{{ $team->id }}" id="team-{{ $team->id }}" @checked(in_array($team->id, old('teams', [])))>
                            <label class="form-check-label" for="team-{{ $team->id }}">{{ $team->name }}</label>
                        </div>
                    @endforeach
                    <div class="form-text">The organization's owner and admins will see these teams' average scores, never individual answers or comments.</div>
                </fieldset>
            @endif
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('user.organizations.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create organization</button>
        </div>
    </form>
</div>
@endsection
