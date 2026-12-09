<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Emerald Mint is a premium digital banking infrastructure for global USD asset management, instant crypto-fiat conversions, and elite yield portfolios.">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#042B1A">

        <title>@yield('title', 'Emerald Mint Bank')</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="overflow-x-clip bg-obsidian font-sans text-silver antialiased">
        @yield('content')
        @stack('scripts')
    </body>
</html>
