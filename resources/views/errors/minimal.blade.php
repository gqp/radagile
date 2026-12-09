{{-- Branded template for Laravel's built-in error pages (404, 403, 419, 500,
     503...). They all extend errors::minimal, so this one file restyles them.
     No database calls here: it must still render when the DB is down. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Radagile</title>
    @include('layouts.partials.favicons')
    @include('layouts.partials.theme-init')
    @include('layouts.partials.fonts')
    @vite(['resources/sass/app.scss'])
</head>
<body class="site-body">
    <main class="auth-wrap flex-grow-1 align-items-center">
        <div class="auth-card text-center">
            <a href="{{ url('/') }}" aria-label="radagile.com home">
                <img class="auth-card__mark mx-auto" src="{{ asset('imgs/brand/radagile-mark-color.svg') }}" alt="">
            </a>
            <p class="l-eyebrow text-uppercase fw-semibold mb-2" style="letter-spacing: .12em; color: var(--app-accent)">Error @yield('code')</p>
            <h1 class="auth-card__title">@yield('message')</h1>
            <p class="auth-card__subtitle">Let's get you back on track.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ url('/') }}" class="btn btn-primary">Go to the homepage</a>
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-outline-secondary">Go back</a>
            </div>
        </div>
    </main>
</body>
</html>
