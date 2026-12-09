<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Radagile.com - A New Era of Team Growth') }}</title>

    @include('layouts.partials.favicons')

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <style>
        body {
            background-color: #f8f9fa;
            text-align: center;
        }

        .coming-soon {
            margin-top: 10%;
            font-size: 2.5rem;
            font-weight: bold;
            color: #343a40;
        }

        .nav-link {
            color: #343a40 !important;
        }
    </style>

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
<div id="app">
    {{-- Include Navigation --}}
    @include('layouts.home.navigation')
    <main class="py-4">
        @yield('content')
    </main>
</div>
</body>
</html>
