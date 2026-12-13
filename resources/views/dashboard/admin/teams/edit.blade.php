@extends('layouts.app')

@section('content')

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <h1>Edit Team: {{ $team->name }}</h1>

    <form method="POST" action="{{ route('admin.teams.update', $team->id) }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="name" class="form-label">Team Name</label>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $team->name) }}" required>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description">{{ old('description', $team->description) }}</textarea>
        </div>

        <div class="mb-3">
            <label for="type" class="form-label">Team Visibility</label>
            <select class="form-control" id="type" name="type" required>
                @foreach (\App\Models\Team::TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $team->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="organization_id" class="form-label">Organization</label>
            <select class="form-select @error('organization_id') is-invalid @enderror" id="organization_id" name="organization_id">
                <option value="">No organization</option>
                @foreach (\App\Models\Organization::orderBy('name')->get(['id', 'name']) as $organization)
                    <option value="{{ $organization->id }}" @selected((string) old('organization_id', $team->organization_id) === (string) $organization->id)>{{ $organization->name }}</option>
                @endforeach
            </select>
            @error('organization_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">If the team owner isn't in the organization, they're added as a member.</div>
        </div>

        <div class="mb-3">
            <label for="team_domain_id" class="form-label">Team Domain</label>
            <select class="form-control" id="team_domain_id" name="team_domain_id" required>
                @foreach ($teamDomains as $domain)
                    <option value="{{ $domain->id }}" {{ old('team_domain_id', $team->team_domain_id) == $domain->id ? 'selected' : '' }}>
                        {{ $domain->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="team_framework_id" class="form-label">Team Framework</label>
            <select class="form-control" id="team_framework_id" name="team_framework_id" required>
                @foreach ($teamFrameworks as $framework)
                    <option value="{{ $framework->id }}" {{ old('team_framework_id', $team->team_framework_id) == $framework->id ? 'selected' : '' }}>
                        {{ $framework->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <x-team-practices :team="$team" framework-select="team_framework_id" />

        <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="open_to_join_requests" name="open_to_join_requests" value="1"
                   {{ old('open_to_join_requests', $team->open_to_join_requests) ? 'checked' : '' }}>
            <label for="open_to_join_requests" class="form-check-label">Open to join requests</label>
            <div class="form-text">Only applies to Public teams; private teams are hidden from Browse.</div>
        </div>

        <div class="mb-3">
            <label for="owner_id" class="form-label">Team Owner</label>
            <select class="form-control" id="owner_id" name="owner_id" required>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ old('owner_id', $team->owner_id) == $user->id ? 'selected' : '' }}>
                        {{ $user->name }} ({{ $user->email }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="team_members" class="form-label">Team Members</label>
            <select class="form-control" id="team_members" name="team_members[]" multiple>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}"
                        {{ in_array($user->id, old('team_members', $team->members->pluck('id')->toArray())) ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Update Team</button>
    </form>

@endsection
