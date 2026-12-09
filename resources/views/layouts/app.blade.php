<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Radagile'))</title>

    @include('layouts.partials.favicons')
    @include('layouts.partials.theme-init')
    @include('layouts.partials.fonts')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="app-body">
<a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary" style="z-index: 2000" href="#main">Skip to content</a>

<div class="app-layout">
    @include('layouts.partials.sidebar')

    <div class="app-main">
        @include('layouts.partials.topbar')

        <main id="main" class="app-content">
            <div class="container app-container">
                @yield('content')
            </div>
        </main>

        @include('layouts.partials.app-footer')
    </div>
</div>

@yield('scripts')
@stack('scripts')
</body>
</html>
