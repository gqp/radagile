{{-- App sidebar: purple, static at lg+, an offcanvas below (opened from the top bar). --}}
<aside class="app-sidebar offcanvas-lg offcanvas-start" id="appSidebar" tabindex="-1" aria-label="Main navigation">
    <div class="app-sidebar__brand">
        <a href="{{ route('dashboard') }}" aria-label="radagile.com dashboard">
            <img src="{{ asset('imgs/brand/radagile-horizontal-color-reversed.svg') }}" alt="radagile.com">
        </a>
        <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Close navigation menu"></button>
    </div>

    <nav>
        <ul class="app-nav">
            <li><a href="{{ route('dashboard') }}" class="app-nav__link {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><i class="bi bi-speedometer2" aria-hidden="true"></i>Dashboard</a></li>
            @unless (Auth::user()->hasPermissionTo('access-admin-panel'))
                <li><a href="{{ route('user.organizations.index') }}" class="app-nav__link {{ request()->routeIs('user.organizations.*') ? 'active' : '' }}" @if(request()->routeIs('user.organizations.*')) aria-current="page" @endif><i class="bi bi-buildings" aria-hidden="true"></i>Organizations</a></li>
            @endunless
            <li><a href="{{ route('user.teams.index') }}" class="app-nav__link {{ request()->routeIs('user.teams.index') || request()->routeIs('user.teams.show') || request()->routeIs('user.teams.edit') ? 'active' : '' }}" @if(request()->routeIs('user.teams.index') || request()->routeIs('user.teams.show') || request()->routeIs('user.teams.edit')) aria-current="page" @endif><i class="bi bi-people" aria-hidden="true"></i>My Teams</a></li>
            <li><a href="{{ route('user.teams.browse') }}" class="app-nav__link {{ request()->routeIs('user.teams.browse') ? 'active' : '' }}" @if(request()->routeIs('user.teams.browse')) aria-current="page" @endif><i class="bi bi-compass" aria-hidden="true"></i>Browse Teams</a></li>
            <li><a href="{{ route('user.assessments.index') }}" class="app-nav__link {{ request()->routeIs('user.assessments.*') ? 'active' : '' }}" @if(request()->routeIs('user.assessments.*')) aria-current="page" @endif><i class="bi bi-clipboard-data" aria-hidden="true"></i>Assessments</a></li>
            @if (Auth::user()->hasPermissionTo('access-admin-panel'))
                <li><a href="{{ route('admin.profile') }}" class="app-nav__link {{ request()->routeIs('admin.profile') ? 'active' : '' }}"><i class="bi bi-person-circle" aria-hidden="true"></i>Profile</a></li>
            @else
                <li><a href="{{ route('user.profile') }}" class="app-nav__link {{ request()->routeIs('user.profile') ? 'active' : '' }}"><i class="bi bi-person-circle" aria-hidden="true"></i>Profile</a></li>
            @endif
            <li><a href="{{ route('billing.index') }}" class="app-nav__link {{ request()->routeIs('billing.*') ? 'active' : '' }}" @if(request()->routeIs('billing.*')) aria-current="page" @endif><i class="bi bi-credit-card" aria-hidden="true"></i>Billing</a></li>

            @if (Auth::user()->hasPermissionTo('access-admin-panel'))
                <li class="app-nav__header">Administration</li>

                @php($open = request()->routeIs('admin.users.*') || request()->routeIs('admin.roles.*'))
                <li>
                    <button type="button" class="app-nav__link {{ $open ? 'active-group' : '' }}" data-bs-toggle="collapse" data-bs-target="#nav-users" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-users">
                        <i class="bi bi-people" aria-hidden="true"></i>Users & Roles<i class="bi bi-chevron-right app-nav__caret" aria-hidden="true"></i>
                    </button>
                    <ul class="app-nav__sub collapse {{ $open ? 'show' : '' }}" id="nav-users">
                        <li><a href="{{ route('admin.users.index') }}" class="app-nav__link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif><i class="bi bi-person-lines-fill" aria-hidden="true"></i>All Users</a></li>
                        <li><a href="{{ route('admin.roles.index') }}" class="app-nav__link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" @if(request()->routeIs('admin.roles.*')) aria-current="page" @endif><i class="bi bi-shield-check" aria-hidden="true"></i>Roles</a></li>
                    </ul>
                </li>

                @php($open = request()->routeIs('admin.teams.*') || request()->routeIs('admin.organizations.*') || request()->routeIs('admin.team-frameworks.*') || request()->routeIs('admin.team-domains.*') || request()->routeIs('admin.team-member-roles.*'))
                <li>
                    <button type="button" class="app-nav__link {{ $open ? 'active-group' : '' }}" data-bs-toggle="collapse" data-bs-target="#nav-teams" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-teams">
                        <i class="bi bi-diagram-3" aria-hidden="true"></i>Teams<i class="bi bi-chevron-right app-nav__caret" aria-hidden="true"></i>
                    </button>
                    <ul class="app-nav__sub collapse {{ $open ? 'show' : '' }}" id="nav-teams">
                        <li><a href="{{ route('admin.teams.index') }}" class="app-nav__link {{ request()->routeIs('admin.teams.index') || request()->routeIs('admin.teams.show') || request()->routeIs('admin.teams.create') || request()->routeIs('admin.teams.edit') ? 'active' : '' }}" @if(request()->routeIs('admin.teams.index') || request()->routeIs('admin.teams.show') || request()->routeIs('admin.teams.create') || request()->routeIs('admin.teams.edit')) aria-current="page" @endif><i class="bi bi-people-fill" aria-hidden="true"></i>All Teams</a></li>
                        <li><a href="{{ route('admin.organizations.index') }}" class="app-nav__link {{ request()->routeIs('admin.organizations.*') ? 'active' : '' }}" @if(request()->routeIs('admin.organizations.*')) aria-current="page" @endif><i class="bi bi-buildings" aria-hidden="true"></i>Organizations</a></li>
                        <li><a href="{{ route('admin.team-frameworks.index') }}" class="app-nav__link {{ request()->routeIs('admin.team-frameworks.*') ? 'active' : '' }}" @if(request()->routeIs('admin.team-frameworks.*')) aria-current="page" @endif><i class="bi bi-gear" aria-hidden="true"></i>Frameworks</a></li>
                        <li><a href="{{ route('admin.team-domains.index') }}" class="app-nav__link {{ request()->routeIs('admin.team-domains.*') ? 'active' : '' }}" @if(request()->routeIs('admin.team-domains.*')) aria-current="page" @endif><i class="bi bi-diagram-2" aria-hidden="true"></i>Domains</a></li>
                        <li><a href="{{ route('admin.team-member-roles.index') }}" class="app-nav__link {{ request()->routeIs('admin.team-member-roles.*') ? 'active' : '' }}" @if(request()->routeIs('admin.team-member-roles.*')) aria-current="page" @endif><i class="bi bi-person-badge" aria-hidden="true"></i>Member Roles</a></li>
                    </ul>
                </li>

                @php($open = request()->routeIs('admin.assessment-templates.*') || request()->routeIs('admin.questions.*') || request()->routeIs('admin.question-categories.*') || request()->routeIs('admin.tags.*'))
                <li>
                    <button type="button" class="app-nav__link {{ $open ? 'active-group' : '' }}" data-bs-toggle="collapse" data-bs-target="#nav-library" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-library">
                        <i class="bi bi-journal-text" aria-hidden="true"></i>Assessment Library<i class="bi bi-chevron-right app-nav__caret" aria-hidden="true"></i>
                    </button>
                    <ul class="app-nav__sub collapse {{ $open ? 'show' : '' }}" id="nav-library">
                        <li><a href="{{ route('admin.assessment-templates.index') }}" class="app-nav__link {{ request()->routeIs('admin.assessment-templates.*') ? 'active' : '' }}" @if(request()->routeIs('admin.assessment-templates.*')) aria-current="page" @endif><i class="bi bi-clipboard-check" aria-hidden="true"></i>Templates</a></li>
                        <li><a href="{{ route('admin.questions.index') }}" class="app-nav__link {{ request()->routeIs('admin.questions.*') ? 'active' : '' }}" @if(request()->routeIs('admin.questions.*')) aria-current="page" @endif><i class="bi bi-question-circle" aria-hidden="true"></i>Questions</a></li>
                        <li><a href="{{ route('admin.question-categories.index') }}" class="app-nav__link {{ request()->routeIs('admin.question-categories.*') ? 'active' : '' }}" @if(request()->routeIs('admin.question-categories.*')) aria-current="page" @endif><i class="bi bi-list-ul" aria-hidden="true"></i>Categories</a></li>
                        <li><a href="{{ route('admin.tags.index') }}" class="app-nav__link {{ request()->routeIs('admin.tags.*') ? 'active' : '' }}" @if(request()->routeIs('admin.tags.*')) aria-current="page" @endif><i class="bi bi-tags" aria-hidden="true"></i>Tags</a></li>
                    </ul>
                </li>

                @php($open = request()->routeIs('admin.plans.*') || request()->routeIs('admin.subscriptions.*'))
                <li>
                    <button type="button" class="app-nav__link {{ $open ? 'active-group' : '' }}" data-bs-toggle="collapse" data-bs-target="#nav-plans" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-plans">
                        <i class="bi bi-receipt" aria-hidden="true"></i>Plans & Subscriptions<i class="bi bi-chevron-right app-nav__caret" aria-hidden="true"></i>
                    </button>
                    <ul class="app-nav__sub collapse {{ $open ? 'show' : '' }}" id="nav-plans">
                        <li><a href="{{ route('admin.plans.index') }}" class="app-nav__link {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}" @if(request()->routeIs('admin.plans.*')) aria-current="page" @endif><i class="bi bi-file-earmark-text" aria-hidden="true"></i>Plans</a></li>
                        <li><a href="{{ route('admin.subscriptions.index') }}" class="app-nav__link {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}" @if(request()->routeIs('admin.subscriptions.*')) aria-current="page" @endif><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Subscriptions</a></li>
                    </ul>
                </li>

                @php($open = request()->routeIs('admin.notify-me') || request()->routeIs('admin.invites.*'))
                <li>
                    <button type="button" class="app-nav__link {{ $open ? 'active-group' : '' }}" data-bs-toggle="collapse" data-bs-target="#nav-signups" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-signups">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>Signups & Invites<i class="bi bi-chevron-right app-nav__caret" aria-hidden="true"></i>
                    </button>
                    <ul class="app-nav__sub collapse {{ $open ? 'show' : '' }}" id="nav-signups">
                        <li><a href="{{ route('admin.notify-me') }}" class="app-nav__link {{ request()->routeIs('admin.notify-me') ? 'active' : '' }}" @if(request()->routeIs('admin.notify-me')) aria-current="page" @endif><i class="bi bi-chat-dots" aria-hidden="true"></i>Notify-me</a></li>
                        <li><a href="{{ route('admin.invites.index') }}" class="app-nav__link {{ request()->routeIs('admin.invites.*') ? 'active' : '' }}" @if(request()->routeIs('admin.invites.*')) aria-current="page" @endif><i class="bi bi-envelope-open" aria-hidden="true"></i>Invites</a></li>
                    </ul>
                </li>

                <li><a href="{{ route('admin.settings') }}" class="app-nav__link {{ request()->routeIs('admin.settings') ? 'active' : '' }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif><i class="bi bi-sliders" aria-hidden="true"></i>Settings</a></li>
            @endif

            <li class="mt-3">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="app-nav__link"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Log out</button>
                </form>
            </li>
        </ul>
    </nav>
</aside>
