<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2563eb">
    <meta name="application-name" content="Автосервис">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Автосервис">

    <title>{{ $title ?? config('app.name') }}</title>

    <link rel="manifest" href="/manifest.webmanifest?v=2">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon-wrench-v2.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192-wrench-v2.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    <x-sidebar />

    <div class="min-h-screen pt-14 lg:pl-64 lg:pt-0">
        {{ $slot }}
    </div>

    <x-install-app-prompt />

    @livewireScripts
</body>
</html>
