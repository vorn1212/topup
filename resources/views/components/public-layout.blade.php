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
    <link rel="icon" type="image/png" href="{{ $siteSettings->faviconUrl() ?: asset('art/we-icon-v1.png') }}">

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
    <div class="gg-orbs" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
    @include('layouts._halloween')
    @include('layouts._lightning')

    <header class="border-b bg-white site-nav">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center"><x-brand-logo img-class="h-10 w-auto" mark-class="h-8 sm:h-9" text-class="whitespace-nowrap text-lg font-extrabold tracking-wide uppercase sm:text-xl" /></a>

            @php
                // The games for the "Top Up Game" menu, kept for a few minutes so the menu adds no query to most pages.
                $menuGames = \Illuminate\Support\Facades\Cache::remember(\App\Models\Game::MENU_CACHE_KEY, 300, fn () => \App\Models\Game::query()
                    ->active()->orderBy('sort_order')->orderBy('name')->limit(10)->get(['id', 'name', 'slug', 'logo'])
                    ->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug, 'logo' => $g->logoUrl()])->all());
            @endphp
            <nav class="kt-pillnav hidden items-center gap-1 text-sm font-semibold sm:flex" aria-label="{{ __('Menu') }}">
                <a href="{{ route('home') }}" @class(['nav-ink-link', 'is-active' => request()->routeIs('home')])>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
                    {{ __('Home') }}
                </a>
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                    <button type="button" @click="open = ! open" :aria-expanded="open.toString()" @class(['nav-ink-link', 'is-active' => request()->routeIs('games.*')])>
                        {{ __('Top Up Game') }}
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div x-show="open" x-transition.opacity style="display: none" class="kt-menu">
                        @foreach ($menuGames as $mg)
                            <a href="{{ route('games.show', $mg['slug']) }}">
                                @if ($mg['logo'])<img src="{{ $mg['logo'] }}" alt="" loading="lazy">@else<span class="kt-menu-initial">{{ mb_substr($mg['name'], 0, 1) }}</span>@endif
                                {{ $mg['name'] }}
                            </a>
                        @endforeach
                        <a href="{{ route('games.index') }}" class="kt-menu-all">{{ __('All Games') }} →</a>
                    </div>
                </div>
                @auth
                    <a href="{{ route('wallet.index') }}" class="nav-ink-link">{{ __('Wallet') }}</a>
                    <a href="{{ route('orders.index') }}" class="nav-ink-link">{{ __('History') }}</a>
                @endauth
                <a href="{{ route('contact') }}" @class(['nav-ink-link', 'is-active' => request()->routeIs('contact')])>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="2" y="14" width="5" height="6" rx="2"/><rect x="17" y="14" width="5" height="6" rx="2"/></svg>
                    {{ __('Support') }}
                </a>
            </nav>

            {{-- On phones the flags and account buttons fold into a menu opened by the icon button. --}}
            <div class="kt-acct" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                <button type="button" class="kt-acct-toggle" @click="menu = ! menu" :aria-expanded="menu.toString()" aria-controls="kt-acct-panel" aria-label="{{ __('Menu') }}">
                    <svg x-show="! menu" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="menu" style="display: none" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
                <div id="kt-acct-panel" class="kt-acct-panel text-sm" :class="{ 'is-open': menu }">
                    <x-language-switcher />
                    @auth
                        @can('dashboard.view')
                            <a href="{{ route('admin.dashboard') }}" class="kt-btn-ghost !px-3 !py-1.5 text-sm">{{ __('Admin') }}</a>
                        @endcan
                        <a href="{{ route('dashboard') }}" class="kt-btn-gold !px-3 !py-1.5 text-sm">{{ __('Dashboard') }}</a>
                        <form method="POST" action="{{ route('logout') }}" class="kt-logout">
                            @csrf
                            <button type="submit" class="kt-btn-ghost kt-logout-btn !px-3 !py-1.5 text-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 012 2v12a2 2 0 01-2 2h-3"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/></svg>
                                {{ __('Log Out') }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="kt-btn-ghost inline-flex !px-3 !py-1.5 text-sm">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="kt-btn-gold !px-3 !py-1.5 text-sm">{{ __('Register') }}</a>
                    @endauth
                </div>
            </div>
            <style>
                .kt-acct { position: relative; }
                .kt-acct-panel { display: flex; align-items: center; gap: .75rem; }
                .kt-acct-toggle { display: none; }
                .kt-logout { margin: 0; }
                .kt-logout-btn { cursor: pointer; }
                .kt-logout-btn:hover { border-color: #f87171 !important; background: rgba(248, 113, 113, .12) !important; color: #fecaca !important; }
                @media (max-width: 639.98px) {
                    .kt-acct-toggle { display: inline-flex; align-items: center; justify-content: center; width: 2.6rem; height: 2.6rem; border-radius: .75rem;
                        color: #f4ecff; background: rgba(255, 255, 255, .06); border: 1px solid rgba(196, 167, 255, .4); }
                    .kt-acct-toggle[aria-expanded="true"] { border-color: var(--kt-gold, #f5b301); color: var(--kt-gold-2, #ffd54a); }
                    .kt-acct-panel { display: none; position: absolute; right: 0; top: calc(100% + .6rem); z-index: 50; min-width: 13rem;
                        flex-direction: column; align-items: stretch; gap: .6rem; padding: .75rem; border-radius: 1rem;
                        background: #19052e; border: 1px solid rgba(196, 167, 255, .35); box-shadow: 0 18px 40px rgba(5, 0, 20, .6); }
                    .kt-acct-panel.is-open { display: flex; }
                    .kt-acct-panel > form { justify-content: center; }
                    .kt-acct-panel .kt-logout-btn { width: 100%; justify-content: center; padding-top: .6rem !important; padding-bottom: .6rem !important; }
                    .kt-acct-panel > a { justify-content: center; text-align: center; padding-top: .6rem !important; padding-bottom: .6rem !important; }
                }
            </style>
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

    @include('layouts._site-footer')

    @include('layouts._bottom-nav')
</body>
</html>
