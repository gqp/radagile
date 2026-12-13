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

                            {{-- AI assistant --}}
                            <div class="mt-4 mb-4" id="ai-assistant">
                                <h5 class="text-secondary"><i class="bi bi-stars"></i> AI assistant</h5>
                                <hr>
                                @if (! $ai['configured'])
                                    <div class="alert alert-warning small">
                                        <strong>No Anthropic API key.</strong> AI features stay hidden until <code>ANTHROPIC_API_KEY</code> is set on the server.
                                    </div>
                                @else
                                    <p class="small text-body-secondary mb-3">Model: <code>{{ $ai['model'] }}</code></p>
                                @endif

                                <form action="{{ route('admin.ai.update') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="ai_enabled" value="0">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" role="switch" name="ai_enabled" value="1" id="ai_enabled" @checked($ai['enabled'])>
                                        <label class="form-check-label fw-semibold" for="ai_enabled">AI assistant on</label>
                                        <div class="form-text mt-0">Master switch. Off hides every AI feature for everyone.</div>
                                    </div>
                                    @foreach ($ai['features'] as $feature)
                                        <input type="hidden" name="ai_feature_{{ $feature['key'] }}" value="0">
                                        <div class="form-check form-switch mb-2 ms-4">
                                            <input class="form-check-input" type="checkbox" role="switch" name="ai_feature_{{ $feature['key'] }}" value="1" id="ai_feature_{{ $feature['key'] }}" @checked($feature['on'])>
                                            <label class="form-check-label" for="ai_feature_{{ $feature['key'] }}">{{ $feature['label'] }}</label>
                                            @if ($feature['help'])<div class="form-text mt-0">{{ $feature['help'] }}</div>@endif
                                        </div>
                                    @endforeach
                                    <button type="submit" class="btn btn-primary btn-sm mt-2">Save AI settings</button>
                                </form>

                                <div class="row g-3 mt-2">
                                    <div class="col-sm-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <div class="small text-body-secondary">This month</div>
                                            <div class="fs-4 fw-semibold">{{ number_format($ai['usesThisMonth']) }} {{ Str::plural('use', $ai['usesThisMonth']) }}</div>
                                            <div class="small text-body-secondary">≈ {{ \App\Services\Ai\Ai::money($ai['costThisMonth']) }} estimated cost</div>
                                            @if ($ai['sharedThisMonth'])
                                                <div class="small text-body-secondary">+ {{ $ai['sharedThisMonth'] }} shared {{ Str::plural('explanation', $ai['sharedThisMonth']) }} reused free</div>
                                            @endif
                                            @foreach ($ai['byFeature'] as $row)
                                                <div class="small mt-1">{{ \App\Services\Ai\Ai::FEATURES[$row->feature] ?? $row->feature }}: {{ $row->uses }} {{ Str::plural('use', $row->uses) }} (≈ {{ \App\Services\Ai\Ai::money((float) $row->cost) }})</div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <div class="small text-body-secondary mb-1">AI tools by plan</div>
                                            @foreach ($ai['plans'] as $plan)
                                                @php $tools = collect(\App\Services\Ai\Ai::planFeatures())->filter(fn ($l, $k) => $plan->hasFeature($k)); @endphp
                                                <div class="small d-flex justify-content-between gap-2">
                                                    <span>{{ $plan->name }}</span>
                                                    <strong class="text-end">
                                                        @if ($tools->isEmpty())
                                                            No AI
                                                        @else
                                                            {{ $tools->values()->implode(', ') }} · {{ $plan->ai_monthly_limit === null ? 'unlimited' : $plan->ai_monthly_limit.'/month' }}
                                                        @endif
                                                    </strong>
                                                </div>
                                            @endforeach
                                            <a href="{{ route('admin.plans.index') }}" class="small d-inline-block mt-2">Choose AI tools and limits in Plans</a>
                                            <div class="form-text">Admins are unlimited.</div>
                                        </div>
                                    </div>
                                </div>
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
                                        {{ collect(['users' => 'user', 'teams' => 'team', 'assessments' => 'assessment', 'organizations' => 'organization', 'invites' => 'invite code'])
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

