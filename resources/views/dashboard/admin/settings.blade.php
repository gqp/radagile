@extends('layouts.app')

@section('content')
    <!-- Include Navbar -->
    <div class="app-container">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-10">
                    @include('dashboard.admin.partials._alerts')

                    {{-- Settings Card --}}
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="bi bi-gear-fill"></i> Admin Settings
                            </h4>
                            <span>Welcome, {{ Auth::user()->name }}</span>
                        </div>

                        <div class="card-body">
                            <h5 class="text-secondary">
                                <i class="bi bi-sliders"></i> System Settings
                            </h5>
                            <hr>

                            {{-- Invitation System Toggle --}}
                            <div class="mb-4">
                                <form action="{{ route('admin.invites.toggle') }}" method="POST"
                                      id="invitationSystemToggleForm">
                                    @csrf
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <label for="invitationSystemToggle" class="me-3">
                                            <strong>Invitation System</strong>
                                            <br>
                                            <small class="text-muted">
                                                Allow only invited users to register.
                                            </small>
                                        </label>
                                        <div class="form-check form-switch ms-auto">
                                            <input
                                                    type="checkbox"
                                                    class="form-check-input"
                                                    id="invitationSystemToggle"
                                                    name="invite_only"
                                                    value="1"
                                                    {{ \App\Models\Setting::get('invite_only') ? 'checked' : '' }}
                                                    onchange="document.getElementById('invitationSystemToggleForm').submit();">
                                        </div>
                                    </div>
                                </form>
                            </div>

                            {{-- Live homepage toggle --}}
                            <div class="mb-4">
                                <form action="{{ route('admin.homepage.update') }}" method="POST"
                                      id="homepageLiveToggleForm">
                                    @csrf
                                    <input type="hidden" name="homepage_live" value="0">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <label for="homepageLiveToggle" class="me-3">
                                            <strong>Live homepage</strong>
                                            <br>
                                            <small class="text-muted">
                                                On: visitors to {{ url('/') }} see the landing page. Off: they see the Coming Soon page.
                                                <a href="{{ route('admin.homepage.preview') }}" target="_blank" rel="noopener">Preview the landing page</a>
                                            </small>
                                        </label>
                                        <div class="form-check form-switch ms-auto">
                                            <input
                                                    type="checkbox"
                                                    class="form-check-input"
                                                    id="homepageLiveToggle"
                                                    name="homepage_live"
                                                    value="1"
                                                    {{ \App\Models\Setting::get('homepage_live') ? 'checked' : '' }}
                                                    onchange="if (confirm(this.checked ? 'Make the landing page the live homepage?' : 'Switch the homepage back to Coming Soon?')) { document.getElementById('homepageLiveToggleForm').submit(); } else { this.checked = !this.checked; }">
                                        </div>
                                    </div>
                                </form>
                            </div>

                            {{-- Notify Me System Toggle --}}
                            <div class="mb-4">
                                <form action="{{ route('admin.notify-me.toggle-global') }}" method="POST"
                                      id="notifyMeToggleForm">
                                    @csrf
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <label for="notifyMeToggle" class="me-3">
                                            <strong>Notify Me System</strong>
                                            <br>
                                            <small class="text-muted">
                                                Enable or disable global notifications.
                                            </small>
                                        </label>
                                        <div class="form-check form-switch ms-auto">
                                            <input
                                                    type="checkbox"
                                                    class="form-check-input"
                                                    id="notifyMeToggle"
                                                    name="notify_me"
                                                    value="1"
                                                    {{ \App\Models\Setting::get('notify_me') ? 'checked' : '' }}
                                                    onchange="document.getElementById('notifyMeToggleForm').submit();">
                                        </div>
                                    </div>
                                </form>
                            </div>

                            {{-- Developer Tools --}}
                            <div class="mt-4">
                                <h5 class="text-secondary">
                                    <i class="bi bi-wrench-adjustable"></i> Developer Tools
                                </h5>
                                <hr>
                                @php($hasDemoData = array_sum($demoData) > 0)
                                <div class="alert {{ $demoDataQueued ? 'alert-info' : ($hasDemoData ? 'alert-success' : 'alert-secondary') }} py-2 small" role="status" data-testid="demo-data-status">
                                    @if ($demoDataQueued)
                                        <i class="bi bi-hourglass-split"></i>
                                        <strong>Generating demo data…</strong> waiting for the queue worker. Refresh in a minute.
                                        @if ($hasDemoData)<br>@endif
                                    @endif
                                    @if ($hasDemoData)
                                        <i class="bi bi-check-circle"></i>
                                        <strong>Demo data present:</strong>
                                        {{ collect(['users' => 'user', 'teams' => 'team', 'assessments' => 'assessment', 'invites' => 'invite code'])
                                            ->map(fn ($label, $key) => $demoData[$key].' '.Str::plural($label, $demoData[$key]))
                                            ->join(', ') }}.
                                    @elseif (! $demoDataQueued)
                                        <i class="bi bi-dash-circle"></i>
                                        <strong>No demo data</strong> in the database.
                                    @endif
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="me-3">
                                        <strong>Generate Demo Data</strong>
                                        <br>
                                        <small class="text-muted">
                                            Creates demo users, teams, and months of historical assessments with realistic
                                            trend data. Safe to run more than once — existing demo data won't be duplicated.
                                            Runs in the background and can take a minute or two.
                                        </small>
                                    </div>
                                    <form action="{{ route('admin.demo-data.run') }}" method="POST" class="ms-auto">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-secondary btn-sm text-nowrap"
                                                onclick="return confirm('This will add demo users, teams, and assessments to the database. Continue?')">
                                            <i class="bi bi-database-add"></i> Generate Demo Data
                                        </button>
                                    </form>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                    <div class="me-3">
                                        <strong>Remove Demo Data</strong>
                                        <br>
                                        <small class="text-muted">
                                            Deletes all demo users, teams, and their assessments/subscriptions. The demo
                                            questions added to the shared question library are left in place, since real
                                            assessments may have started using them.
                                        </small>
                                    </div>
                                    <form action="{{ route('admin.demo-data.remove') }}" method="POST" class="ms-auto">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm text-nowrap"
                                                onclick="return confirm('This will permanently delete all demo users, teams, assessments, and subscriptions. Continue?')">
                                            <i class="bi bi-database-dash"></i> Remove Demo Data
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

