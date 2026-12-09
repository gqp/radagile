{{-- Public purple nav bar (landing page, About, login/register, Coming Soon).
     On the landing page the section links are in-page anchors; elsewhere they
     point back to them, but only once the landing page is live. --}}
@php
    $onLanding = $onLanding ?? false;
    $live = $onLanding || (bool) \App\Models\Setting::get('homepage_live');
    $base = $onLanding ? '' : url('/');
    $showPricing = $live && ($showPricing ?? \App\Models\Plan::cached()->where('is_active', true)->isNotEmpty());
    $aboutUrl = $live ? $base.'#about' : route('about');
@endphp
<header class="l-nav" data-nav>
    <div class="l-wrap l-nav__bar">
        <a href="{{ url('/') }}" class="l-nav__logo" aria-label="radagile.com home">
            <img src="{{ asset('imgs/brand/radagile-horizontal-color-reversed.svg') }}" alt="radagile.com" width="190" height="34">
        </a>
        <nav class="l-nav__links" aria-label="Main">
            @if ($live)
                <a href="{{ $base }}#how">How it works</a>
                <a href="{{ $base }}#features">Features</a>
                @if ($showPricing)<a href="{{ $base }}#pricing">Pricing</a>@endif
            @endif
            <a href="{{ $aboutUrl }}">About</a>
        </nav>
        <div class="l-nav__actions">
            <button type="button" class="l-icon-btn" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false">
                <svg class="l-theme-icon--moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                <svg class="l-theme-icon--sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            @auth
                <a href="{{ route('dashboard') }}" class="l-btn l-btn--lavender l-nav__cta">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="l-nav__login">Log in</a>
                <a href="{{ route('register') }}" class="l-btn l-btn--lavender l-nav__cta">Start free</a>
            @endauth
            <button type="button" class="l-icon-btn l-nav__menu-btn" data-menu-toggle aria-label="Open menu" aria-expanded="false" aria-controls="mobile-menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <nav class="l-wrap l-nav__mobile" id="mobile-menu" aria-label="Mobile">
        @if ($live)
            <a href="{{ $base }}#how">How it works</a>
            <a href="{{ $base }}#features">Features</a>
            @if ($showPricing)<a href="{{ $base }}#pricing">Pricing</a>@endif
        @endif
        <a href="{{ $aboutUrl }}">About</a>
        @auth
            <a href="{{ route('dashboard') }}">Dashboard</a>
        @else
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('register') }}">Start free</a>
        @endauth
    </nav>
</header>
