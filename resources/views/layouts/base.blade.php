<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FAF7F2">
    <title>@yield('title', 'Home') - {{ config('app.name') }}</title>
    <meta name="description" content="@yield('description', 'Trattoria modern: pasta, pizza, dan cerita di meja.')">

    <link rel="icon" href="{{ asset('favicon.ico') }}">

    @stack('head')

    @vite('resources/sass/app.scss')

    @stack('styles')
</head>

<body class="@yield('body-class')">
    @yield('body')

    @vite('resources/js/app.js')

    @stack('scripts')
</body>

</html>
