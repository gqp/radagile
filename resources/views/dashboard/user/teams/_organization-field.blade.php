{{-- Optional organization for a team the user owns: only their own organizations. --}}
@php
    $organizations = \App\Models\Organization::forUser(auth()->user())->get(['id', 'name']);
    $current = old('organization_id', $team->organization_id ?? null);
@endphp
@if ($organizations->isNotEmpty())
    <div class="mb-3">
        <label for="organization_id" class="form-label fw-semibold">Organization</label>
        <select name="organization_id" id="organization_id" class="form-select @error('organization_id') is-invalid @enderror">
            <option value="">None</option>
            @foreach ($organizations as $organization)
                <option value="{{ $organization->id }}" @selected((string) $current === (string) $organization->id)>{{ $organization->name }}</option>
            @endforeach
        </select>
        @error('organization_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">The organization's owner and admins see this team's average scores, never individual answers or comments.</div>
    </div>
@endif
