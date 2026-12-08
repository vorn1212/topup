<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/png" href="{{ app(\App\Services\SiteSettings::class)->faviconUrl() ?: asset('art/we-icon-v1.png') }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @include('layouts._fonts')
        @include('layouts._branding')
        @include('layouts._gaming')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            /* Login / register / password pages: purple glass card, dark inputs with light text, gold buttons. */
            .auth-card { border: 1px solid rgba(196, 167, 255, .45); border-radius: 1.25rem !important; box-shadow: 0 0 50px rgba(124, 58, 237, .35) !important; }
            .auth-card input:not([type=checkbox]):not([type=radio]) { background: #1a0b3d !important; color: #f4ecff !important; caret-color: #f5b301; }
            .auth-card input::placeholder { color: #a78bfa !important; }
            .auth-card input + button, .auth-card input ~ button { background: transparent !important; color: #e9ddff !important; }
            .auth-card input + button *, .auth-card input ~ button *, .auth-card button[type=button] svg, .auth-card button[type=button] svg * { color: #e9ddff !important; }
            .auth-card .auth-link { color: #ffd54a !important; text-decoration: underline; }
            .auth-card .auth-link:hover { color: #fff !important; }
            .auth-card .auth-btn { background: linear-gradient(180deg, #ffd54a, #f5a300) !important; color: #1a0a00 !important; border: 0 !important; font-weight: 700; box-shadow: 0 6px 20px rgba(245, 179, 1, .35); }
            .auth-card .auth-btn:hover { filter: brightness(1.08); }
            .auth-card .auth-btn-outline { display: flex; align-items: center; justify-content: center; width: 100%; margin-top: .75rem; padding: .55rem 1rem; border: 1px solid rgba(196, 167, 255, .6); border-radius: .75rem; color: #f4ecff !important; font-weight: 600; font-size: .875rem; text-decoration: none; }
            .auth-card .auth-btn-outline:hover { border-color: #f5b301; background: rgba(245, 179, 1, .08); }
        </style>
    </head>
    <body class="gaming-bg font-sans text-gray-900 antialiased">
        @include('layouts._lightning')
        <div class="gg-orbs" aria-hidden="true"><span></span><span></span><span></span></div>
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 site-bg">
            <div class="mb-3">
                <x-language-switcher />
            </div>

            <div>
                <a href="/">
                    <x-brand-logo img-class="h-20 w-auto" mark-class="h-14" text-class="kt-gold-text text-3xl font-extrabold tracking-wide uppercase" />
                </a>
            </div>

            <div class="auth-card w-full sm:max-w-md mt-6 px-6 py-6 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
