@php($user = Auth::user())
<header class="app-topbar">
    <div class="app-topbar__inner">
        <button type="button" class="app-icon-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open navigation menu">
            <i class="bi bi-list fs-5" aria-hidden="true"></i>
        </button>
        <a href="{{ route('dashboard') }}" class="app-topbar__logo d-lg-none" aria-label="radagile.com dashboard">
            <img src="{{ asset('imgs/brand/radagile-mark-color.svg') }}" alt="">
        </a>

        <div class="ms-auto d-flex align-items-center gap-2">
            <button type="button" class="app-icon-btn" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false">
                <i class="bi bi-moon theme-icon-moon" aria-hidden="true"></i>
                <i class="bi bi-sun theme-icon-sun" aria-hidden="true"></i>
            </button>

            @if ($user)
                <div class="dropdown">
                    <button type="button" class="app-user dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="app-avatar-initial" aria-hidden="true">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                        <span class="d-none d-sm-inline">{{ $user->name }}</span>
                        @if ($user->hasPermissionTo('access-admin-panel'))
                            <span class="badge bg-primary">Admin</span>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li class="px-3 py-2 small text-body-secondary">{{ $user->email }}</li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ $user->hasPermissionTo('access-admin-panel') ? route('admin.profile') : route('user.profile') }}">
                                <i class="bi bi-person me-2" aria-hidden="true"></i>Profile
                            </a>
                        </li>
                        <li><a class="dropdown-item" href="{{ route('billing.index') }}"><i class="bi bi-credit-card me-2" aria-hidden="true"></i>Billing</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @endif
        </div>
    </div>
</header>
