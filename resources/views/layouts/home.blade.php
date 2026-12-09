<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Radagile — A New Era of Team Growth')</title>

    @include('layouts.partials.favicons')
    @include('layouts.partials.theme-init')
    @include('layouts.partials.fonts')
    @vite(['resources/sass/app.scss', 'resources/css/landing.css', 'resources/js/app.js', 'resources/js/site-nav.js'])
    @stack('styles')
</head>
<body class="site-body">
<a class="l-skip" href="#main">Skip to content</a>

@include('site.nav')

<main id="main" class="site-main">
    @yield('content')
</main>

@include('site.footer')

@yield('scripts')
@stack('scripts')
</body>
</html>
