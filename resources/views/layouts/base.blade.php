<!DOCTYPE html>
<html lang="{{ $activeLocale->value }}" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Discord')</title>
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('assets/common/favicon.png') }}">
    <script type="application/json" id="app-i18n">{!! $clientI18nJson !!}</script>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body_class')">
    @yield('body')
    @stack('scripts')
</body>
</html>
