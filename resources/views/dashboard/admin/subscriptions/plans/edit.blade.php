@extends('layouts.app')

@section('content')
    <!-- Include Navbar -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="card shadow-sm">
                    {{-- Card Header --}}
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Plan</h4>
                        <a href="{{ route('admin.plans.index') }}" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-arrow-left"></i> Back to Plans
                        </a>
                    </div>

                    {{-- Card Body --}}
                    <div class="card-body">
                        <form action="{{ route('admin.plans.update', $plan->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            {{-- Plan Name --}}
                            <div class="mb-3">
                                <label for="name" class="form-label">Plan Name</label>
                                <input type="text" name="name" id="name" class="form-control"
                                       value="{{ old('name', $plan->name) }}" required>
                            </div>

                            {{-- Description --}}
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea name="description" id="description"
                                          class="form-control">{{ old('description', $plan->description) }}</textarea>
                            </div>

                            {{-- Price --}}
                            <div class="mb-3">
                                <label for="price" class="form-label">Price</label>
                                <input type="number" name="price" id="price" class="form-control" step="0.01"
                                       value="{{ old('price', $plan->price) }}" required>
                            </div>

                            {{-- Interval --}}
                            <div class="mb-3">
                                <label for="interval" class="form-label">Interval</label>
                                <select name="interval" id="interval" class="form-select" required>
                                    <option value="free" {{ old('interval', $plan->interval) === 'free' ? 'selected' : '' }}>Free</option>
                                    <option value="monthly" {{ old('interval', $plan->interval) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="yearly" {{ old('interval', $plan->interval) === 'yearly' ? 'selected' : '' }}>Yearly</option>
                                    <option value="lifetime" {{ old('interval', $plan->interval) === 'lifetime' ? 'selected' : '' }}>Lifetime</option>
                                </select>
                            </div>

                            {{-- Stripe Price ID --}}
                            <div class="mb-3">
                                <span class="form-label d-block">Stripe</span>
                                @if (! \App\Services\StripePlanSync::sellable($plan))
                                    <span class="text-body-secondary small">Not sold through Stripe (free or lifetime). Switch to a paid monthly or yearly plan to sell it.</span>
                                @elseif ($plan->stripe_price_id)
                                    <span class="badge bg-success">Synced</span>
                                    <span class="badge bg-light text-dark border">{{ $plan->stripe_livemode ? 'Live' : 'Test' }} mode</span>
                                    <code class="small ms-1">{{ $plan->stripe_price_id }}</code>
                                    @if ($url = \App\Services\StripePlanSync::dashboardUrl($plan))
                                        <a href="{{ $url }}" target="_blank" rel="noopener" class="small ms-1">View in Stripe</a>
                                    @endif
                                    <div class="form-text">Saving updates Stripe. Changing the price or interval creates a new Stripe price; existing subscribers keep the price they bought.</div>
                                @else
                                    <span class="badge bg-warning text-dark">Not synced yet</span>
                                    <div class="form-text">Saving will create it in Stripe.</div>
                                @endif
                            </div>

                            {{-- Limits --}}
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="max_teams" class="form-label">Max Teams</label>
                                    <input type="number" class="form-control" id="max_teams" name="max_teams"
                                           value="{{ old('max_teams', $plan->max_teams) }}" min="0" required>
                                    <small class="text-muted">Max number of teams this user can own.</small>
                                    @error('max_teams')
                                    <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="max_members" class="form-label">Max Members per Team</label>
                                    <input type="number" class="form-control" id="max_members" name="max_members"
                                           value="{{ old('max_members', $plan->max_members) }}" min="0" required>
                                    <small class="text-muted">Max members allowed in each team.</small>
                                    @error('max_members')
                                    <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="max_organizations" class="form-label">Max Organizations</label>
                                <input type="number" class="form-control" id="max_organizations" name="max_organizations"
                                       value="{{ old('max_organizations', $plan->max_organizations) }}" min="0" placeholder="Unlimited" style="max-width: 12rem">
                                <small class="text-muted">Organizations this user can own. 0 = none (they can still join others'); blank = unlimited.</small>
                                @error('max_organizations')
                                <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- AI tools (stored as plan features "ai-<tool>") --}}
                            <div class="mb-4 p-3 border rounded-3">
                                <span class="form-label fw-semibold d-block mb-1"><i class="bi bi-stars" aria-hidden="true"></i> AI tools</span>
                                <p class="small text-muted mb-2">Which AI tools people on this plan can use. Admins always have every tool.</p>
                                @php $currentAi = old('features', $plan->features ?? []); @endphp
                                @foreach (\App\Services\Ai\Ai::planFeatures() as $key => $label)
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input ai-feature-check" type="checkbox" role="switch" name="features[]" value="{{ $key }}" id="feature_{{ $key }}" @checked(in_array($key, $currentAi ?? []))>
                                        <label class="form-check-label" for="feature_{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach

                                <label for="ai_monthly_limit" class="form-label mt-3 mb-1">AI uses per user per month</label>
                                <input type="number" class="form-control" id="ai_monthly_limit" name="ai_monthly_limit" value="{{ old('ai_monthly_limit', $plan->ai_monthly_limit) }}" min="0" placeholder="Unlimited" style="max-width: 12rem">
                                <small class="text-muted">Shared across all AI tools. Leave blank for unlimited.</small>
                                @error('ai_monthly_limit')
                                <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>

                            {{-- Active Status --}}
                            <div class="mb-3">
                                <label for="is_active" class="form-label">Status</label>
                                <select name="is_active" id="is_active" class="form-select" required>
                                    <option value="1" {{ old('is_active', $plan->is_active) == '1' ? 'selected' : '' }}>
                                        Active
                                    </option>
                                    <option value="0" {{ old('is_active', $plan->is_active) == '0' ? 'selected' : '' }}>
                                        Inactive
                                    </option>
                                </select>
                            </div>

                            {{-- Feature Toggles --}}
                            <div class="mb-4">
                                <label class="form-label fw-semibold d-flex justify-content-between align-items-center">
                                    <span>Plan Features</span>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleAllFeatures()">Toggle All</button>
                                </label>
                                <div class="row g-2 mt-1">
                                    @foreach ($availableFeatures as $key => $label)
                                        @php
                                            $currentFeatures = old('features', $plan->features ?? []);
                                        @endphp
                                        <div class="col-md-6">
                                            <div class="form-check p-3 border rounded">
                                                <input class="form-check-input feature-check" type="checkbox"
                                                       name="features[]" value="{{ $key }}"
                                                       id="feature_{{ $key }}"
                                                       {{ in_array($key, $currentFeatures) ? 'checked' : '' }}>
                                                <label class="form-check-label w-100" for="feature_{{ $key }}">
                                                    <strong class="d-block">{{ $label }}</strong>
                                                    <small class="text-muted">{{ $key }}</small>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Buttons --}}
                            <div class="d-flex justify-content-between mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Save Changes
                                </button>
                                <a href="{{ route('admin.plans.index') }}" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
function toggleAllFeatures() {
    const boxes = document.querySelectorAll('.feature-check');
    const allChecked = [...boxes].every(b => b.checked);
    boxes.forEach(b => b.checked = !allChecked);
}
</script>
@endpush
