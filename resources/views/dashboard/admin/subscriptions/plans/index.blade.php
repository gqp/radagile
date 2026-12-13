@extends('layouts.app')

@section('content')
    <!-- Include Navbar -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-12">
                <div class="card shadow-sm">
                    {{-- Card Header --}}
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="bi bi-card-list"></i> Manage Plans</h4>
                        <a href="{{ route('admin.plans.create') }}" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-plus-circle"></i> Create New Plan
                        </a>
                    </div>

                    {{-- Card Body --}}
                    <div class="card-body">
                        @include('dashboard.admin.partials._alerts')
                        @if (! \App\Services\StripePlanSync::configured())
                            <div class="alert alert-warning small">Stripe isn't configured (no <code>STRIPE_SECRET</code>), so paid plans can't be synced or sold yet.</div>
                        @endif
                        @if ($plans->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle">
                                    <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Price / Interval</th>
                                        <th>Limits</th>
                                        <th>Features</th>
                                        <th>Status</th>
                                        <th>Stripe</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($plans as $plan)
                                        <tr>
                                            <td>
                                                <strong>{{ $plan->name }}</strong>
                                                @if($plan->description)
                                                    <br><small class="text-muted">{{ Str::limit($plan->description, 50) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                ${{ number_format($plan->price, 2) }}<br>
                                                <small class="text-muted">{{ ucfirst($plan->interval) }}</small>
                                            </td>
                                            <td>
                                                <small>Teams: <strong>{{ $plan->max_teams }}</strong></small><br>
                                                <small>Members: <strong>{{ $plan->max_members }}</strong></small><br>
                                                <small>Organizations: <strong>{{ $plan->max_organizations ?? 'Unlimited' }}</strong></small><br>
                                                <small>AI: <strong>{{ collect(\App\Services\Ai\Ai::planFeatures())->filter(fn ($l, $k) => $plan->hasFeature($k))->values()->implode(', ') ?: 'None' }}</strong>
                                                    @if (collect($plan->features ?? [])->contains(fn ($f) => str_starts_with($f, 'ai-')))
                                                        ({{ $plan->ai_monthly_limit === null ? 'unlimited' : $plan->ai_monthly_limit.'/month' }})
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                @forelse (collect($plan->features ?? [])->reject(fn ($f) => str_starts_with($f, 'ai-')) as $feature)
                                                    <span class="badge bg-primary me-1 mb-1" style="font-size:.7rem">{{ \App\Models\Plan::$availableFeatures[$feature] ?? $feature }}</span>
                                                @empty
                                                    <span class="text-muted small">None</span>
                                                @endforelse
                                            </td>
                                            <td>
                                                <span class="badge {{ $plan->is_active ? 'bg-success' : 'bg-danger' }}">
                                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            <td class="small">
                                                @if (! \App\Services\StripePlanSync::sellable($plan))
                                                    <span class="text-body-secondary">Not sold via Stripe</span>
                                                @elseif ($plan->stripe_price_id)
                                                    <span class="badge bg-success">Synced</span>
                                                    <span class="badge bg-light text-dark border">{{ $plan->stripe_livemode ? 'Live' : 'Test' }}</span>
                                                    @if ($url = \App\Services\StripePlanSync::dashboardUrl($plan))
                                                        <a href="{{ $url }}" target="_blank" rel="noopener" class="d-block">View in Stripe</a>
                                                    @endif
                                                @else
                                                    <span class="badge bg-warning text-dark">Not synced</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('admin.plans.edit', $plan->id) }}" class="btn btn-sm btn-warning">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </a>

                                                <form action="{{ route('admin.plans.destroy', $plan->id) }}" method="POST" style="display: inline-block;"
                                                      onsubmit="return confirm('Are you sure you want to delete this plan? This cannot be undone.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-warning text-center">
                                <i class="bi bi-exclamation-circle"></i> No plans found.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Include Bootstrap modal --}}
    <div class="modal fade" id="deletePlanModal" tabindex="-1" aria-labelledby="deletePlanModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deletePlanModalLabel">Delete Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this plan? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <form id="deletePlanForm" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const deletePlanModal = document.getElementById('deletePlanModal');
            deletePlanModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const planId = button.getAttribute('data-bs-id');
                const form = deletePlanModal.querySelector('#deletePlanForm');
                form.action = `/admin/subscriptions/plans/${planId}`;
            });
        });
    </script>
@endsection
