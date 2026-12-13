@extends('layouts.app')

@section('content')
<div class="container py-4">
    @include('dashboard.user.organizations._alerts')

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h4 class="mb-0"><i class="bi bi-buildings"></i> Organizations</h4>
        <a href="{{ route('admin.organizations.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> New organization</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>{{ $organizations->total() }} {{ Str::plural('organization', $organizations->total()) }}</strong>
            <form method="GET" class="d-flex gap-2" role="search">
                <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name or owner" aria-label="Search organizations">
                <button class="btn btn-outline-secondary btn-sm">Search</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Name</th><th>Owner</th><th class="text-center">Teams</th><th class="text-center">People</th><th>Created</th></tr></thead>
                <tbody>
                    @forelse ($organizations as $organization)
                        <tr>
                            <td><a href="{{ route('admin.organizations.show', $organization) }}" class="fw-semibold">{{ $organization->name }}</a></td>
                            <td class="small">{{ $organization->owner?->name }} <span class="text-body-secondary">{{ $organization->owner?->email }}</span></td>
                            <td class="text-center">{{ $organization->teams_count }}</td>
                            <td class="text-center">{{ $organization->members_count + 1 }}</td>
                            <td class="small text-body-secondary">{{ $organization->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">No organizations{{ $q !== '' ? ' match your search' : ' yet' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($organizations->hasPages())<div class="card-footer">{{ $organizations->links() }}</div>@endif
    </div>
</div>
@endsection
