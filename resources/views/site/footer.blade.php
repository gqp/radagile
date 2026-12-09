@php
    $onLanding = $onLanding ?? false;
    $live = $onLanding || (bool) \App\Models\Setting::get('homepage_live');
    $base = $onLanding ? '' : url('/');
@endphp
<footer class="l-footer">
    <div class="l-wrap">
        <span>&copy; {{ date('Y') }} Radagile.com — A New Era of Team Growth</span>
        <nav aria-label="Footer">
            <a href="{{ $live ? $base.'#about' : route('about') }}">About</a>
            <a href="{{ route('legal.privacy') }}">Privacy</a>
            <a href="{{ route('legal.terms') }}">Terms</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}">Create account</a>
            @endauth
        </nav>
    </div>
</footer>
