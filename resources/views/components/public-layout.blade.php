@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'canonical' => null,
    'noindex' => false,
    'ogType' => 'website',
])

@inject('siteSettings', 'App\Services\SiteSettings')

@php
    $siteName = config('app.name');
    $pageTitle = filled($title) ? $title.' | '.$siteName : $siteName.' | '.__('Game Top-Up');
    $fallback = __('Instant game top-up. Pay with your wallet and receive diamonds, UC and in-game credits in minutes.');
    $pageDescription = \Illuminate\Support\Str::limit(
        trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($description ?: $fallback)))),
        160,
        ''
    );
    $pageCanonical = $canonical ?: url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $pageCanonical }}">
    @if ($noindex)
        <meta name="robots" content="noindex, follow">
    @endif

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageCanonical }}">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">

    @include('layouts._fonts')
    @include('layouts._branding')
    @include('layouts._gaming')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="gaming-bg kt-has-bottom-nav flex min-h-screen flex-col bg-gray-100 site-bg font-sans text-gray-900 antialiased">
    <div class="gg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>
    @include('layouts._halloween')
    @include('layouts._lightning')

    <header class="border-b bg-white site-nav">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center"><x-brand-logo img-class="h-10 w-auto" text-class="text-xl font-extrabold tracking-wide uppercase" /></a>

            <nav class="hidden items-center gap-7 text-sm font-semibold md:flex">
                <a href="{{ route('home') }}" @class(['nav-ink-link', 'is-active' => request()->routeIs('home')])>{{ __('Home') }}</a>
                <a href="{{ route('games.index') }}" @class(['nav-ink-link', 'is-active' => request()->routeIs('games.*')])>{{ __('Games') }}</a>
                @auth
                    <a href="{{ route('wallet.index') }}" class="nav-ink-link">{{ __('Wallet') }}</a>
                    <a href="{{ route('orders.index') }}" class="nav-ink-link">{{ __('History') }}</a>
                @endauth
                <a href="{{ route('contact') }}" @class(['nav-ink-link', 'is-active' => request()->routeIs('contact')])>{{ __('Contact') }}</a>
            </nav>

            <div class="flex items-center gap-2 text-sm sm:gap-3">
                <x-language-switcher />
                @auth
                    <a href="{{ route('dashboard') }}" class="kt-btn-gold !px-3 !py-1.5 text-sm">{{ __('Dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="kt-btn-ghost hidden !px-3 !py-1.5 text-sm sm:inline-flex">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="kt-btn-gold !px-3 !py-1.5 text-sm">{{ __('Register') }}</a>
                @endauth
            </div>
        </div>
    </header>
    <main class="flex-1">
        @unless (request()->routeIs('home'))
            <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="back-link"
                   onclick="if (history.length > 1 && document.referrer.indexOf(location.host) !== -1) { history.back(); return false; }">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    {{ __('Back') }}
                </a>
            </div>
            <style>
                .back-link { display: inline-flex; align-items: center; gap: .35rem; padding: .4rem .9rem .4rem .6rem; border-radius: 9999px; font-size: .9rem; font-weight: 600; color: #f4ecff !important; background: rgba(36, 16, 79, .7); border: 1px solid rgba(196, 167, 255, .4); text-decoration: none; }
                .back-link:hover { border-color: var(--c-primary); color: var(--c-primary) !important; }
            </style>
        @endunless
        {{ $slot }}
    </main>

    <footer class="site-footer border-t bg-white py-6 text-center text-xs text-gray-500">
        @if ($siteSettings->hasContact())
            <div class="mb-4">
                <div class="mb-2 text-sm font-semibold text-gray-700">{{ __('Contact Us') }}</div>
                @include('site._contact-buttons')
            </div>
        @else
            <a href="{{ route('contact') }}" class="mb-3 inline-block text-sm text-indigo-600 hover:underline">{{ __('Contact Us') }}</a>
        @endif
        <div class="mb-2"><a href="{{ route('faq') }}" class="underline">{{ __('FAQ') }}</a> &middot; <a href="{{ route('privacy') }}" class="underline">{{ __('Privacy Policy') }}</a></div>
        <div>&copy; {{ date('Y') }} {{ $siteName }}. {{ __('All rights reserved.') }}</div>
    </footer>

    @include('layouts._bottom-nav')
</body>
</html>
