@extends('layouts.app')

@section('content')
<div class="container py-4" style="max-width: 720px">
    <h4 class="mb-4"><i class="bi bi-buildings"></i> {{ $organization->exists ? 'Edit '.$organization->name : 'New organization' }}</h4>

    <form method="POST" action="{{ $organization->exists ? route('admin.organizations.update', $organization) : route('admin.organizations.store') }}" class="card shadow-sm">
        @csrf
        @if ($organization->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $organization->name) }}" maxlength="120" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="description" class="form-label fw-semibold">Description</label>
                <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror" maxlength="1000">{{ old('description', $organization->description) }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-0">
                <label for="owner_email" class="form-label fw-semibold">Owner's email <span class="text-danger">*</span></label>
                <input type="email" name="owner_email" id="owner_email" class="form-control @error('owner_email') is-invalid @enderror" value="{{ old('owner_email', $organization->owner?->email) }}" required>
                @error('owner_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Must be a registered user.@if ($organization->exists) If you change it, the previous owner stays on as an admin.@endif</div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ $organization->exists ? route('admin.organizations.show', $organization) : route('admin.organizations.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button class="btn btn-primary">{{ $organization->exists ? 'Save' : 'Create organization' }}</button>
        </div>
    </form>
</div>
@endsection
