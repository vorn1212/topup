@inject('footerSite', 'App\Services\SiteSettings')
@php
    $footerGames = \Illuminate\Support\Facades\Cache::remember('footer-games:v1', 300, fn () =>
        \App\Models\Game::query()->active()->orderBy('sort_order')->orderBy('name')->limit(5)->get(['name', 'slug'])
    );
@endphp

<footer class="kt-site-footer">
    <div class="kt-footer-glow" aria-hidden="true"></div>
    <div class="mx-auto max-w-7xl px-4 pb-6 pt-10 sm:px-6 sm:pt-12 lg:px-8">
        <div class="grid gap-9 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr] lg:gap-12">
            <section class="max-w-sm">
                <a href="{{ route('home') }}" class="inline-flex items-center" aria-label="{{ $footerSite->siteName() }} — {{ __('Home') }}">
                    <x-brand-logo img-class="h-12 w-auto" mark-class="h-10" />
                </a>
                <p class="mt-4 max-w-xs text-sm leading-6 text-violet-200/70">{{ __('Fast and safe game top-up. Pay by QR and get your diamonds in minutes.') }}</p>
                <div class="mt-5 flex flex-wrap justify-start gap-2">
                    @if ($footerSite->hasContact())
                        @include('site._contact-buttons')
                    @else
                        <a href="{{ route('contact') }}" class="kt-footer-contact">{{ __('Contact support') }} <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </section>

            <nav aria-label="{{ __('Quick links') }}">
                <h2 class="kt-footer-heading">{{ __('Quick links') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li><a class="kt-footer-link" href="{{ route('home') }}">{{ __('Home') }}</a></li>
                    <li><a class="kt-footer-link" href="{{ route('games.index') }}">{{ __('All games') }}</a></li>
                    <li><a class="kt-footer-link" href="{{ auth()->check() ? route('wallet.index') : route('login') }}">{{ __('Wallet') }}</a></li>
                    <li><a class="kt-footer-link" href="{{ route('contact') }}">{{ __('Support') }}</a></li>
                </ul>
            </nav>

            <nav aria-label="{{ __('Popular games') }}">
                <h2 class="kt-footer-heading">{{ __('Popular games') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @forelse ($footerGames as $footerGame)
                        <li><a class="kt-footer-link" href="{{ route('games.show', $footerGame->slug) }}">{{ $footerGame->name }}</a></li>
                    @empty
                        <li><a class="kt-footer-link" href="{{ route('games.index') }}">{{ __('Browse games') }}</a></li>
                    @endforelse
                </ul>
            </nav>

            <section>
                <h2 class="kt-footer-heading">{{ __('Secure payments') }}</h2>
                <p class="mt-4 text-sm leading-6 text-violet-200/70">{{ __('Pay securely with your preferred local method.') }}</p>
                <div class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Accepted payment methods') }}">
                    <span class="kt-footer-pay kt-footer-khqr">KHQR</span>
                    <span class="kt-footer-pay">ABA PAY</span>
                    <span class="kt-footer-pay">WING</span>
                    <span class="kt-footer-pay">ACLEDA</span>
                    <span class="kt-footer-pay">{{ __('Wallet') }}</span>
                </div>
            </section>
        </div>

        <div class="mt-9 flex flex-col gap-3 border-t border-violet-400/15 pt-5 text-xs text-violet-200/60 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ $footerSite->siteName() }}. {{ __('All rights reserved.') }}</p>
            <div class="flex items-center gap-4">
                <a class="kt-footer-link" href="{{ route('faq') }}">{{ __('FAQ') }}</a>
                <a class="kt-footer-link" href="{{ route('privacy') }}">{{ __('Privacy policy') }}</a>
            </div>
        </div>
    </div>
</footer>

<style>
    .kt-site-footer { position: relative; overflow: hidden; margin-top: 2rem; border-top: 1px solid rgba(180, 80, 255, .32); background: linear-gradient(180deg, rgba(25, 5, 46, .98), #100020); color: #fff; }
    .kt-footer-glow { position: absolute; top: -150px; left: 50%; width: min(800px, 90vw); height: 240px; transform: translateX(-50%); border-radius: 50%; background: #8000ff; opacity: .1; filter: blur(90px); pointer-events: none; }
    .kt-site-footer > div:not(.kt-footer-glow) { position: relative; }
    .kt-footer-heading { color: #fff; font-size: .9rem; font-weight: 800; letter-spacing: .025em; }
    .kt-footer-link { color: #cbb8e8; text-decoration: none; transition: color .15s ease; }
    .kt-footer-link:hover { color: #ffd54a; }
    .kt-footer-contact { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid rgba(213, 0, 255, .45); border-radius: .7rem; padding: .5rem .8rem; background: rgba(128, 0, 255, .14); color: #f5dcff; font-size: .8rem; font-weight: 700; text-decoration: none; }
    .kt-footer-contact:hover { border-color: #d500ff; box-shadow: 0 0 14px rgba(213, 0, 255, .24); }
    .kt-footer-pay { display: inline-flex; align-items: center; border: 1px solid rgba(180, 140, 230, .24); border-radius: .45rem; padding: .3rem .5rem; background: rgba(255, 255, 255, .045); color: #e9ddff; font-size: .65rem; font-weight: 800; letter-spacing: .035em; }
    .kt-footer-khqr { color: #fff; border-color: rgba(245, 62, 73, .55); background: rgba(225, 35, 46, .2); }
    .kt-site-footer .bg-sky-500, .kt-site-footer .bg-blue-600 { padding: .45rem .65rem; border-radius: .6rem; font-size: .75rem; }
    @media (max-width: 639px) { .kt-site-footer { margin-top: 1.25rem; } }
</style>
