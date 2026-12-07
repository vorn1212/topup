@inject('site', 'App\Services\SiteSettings')

@php
    $slides = $site->slides();
    $features = [
        ['title' => 'Instant Top Up', 'text' => 'Fast delivery in minutes', 'icon' => '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>'],
        ['title' => '100% Secure', 'text' => 'Safe payment with KHQR', 'icon' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>'],
        ['title' => 'Best Price', 'text' => 'Low prices every day', 'icon' => '<path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
        ['title' => '24/7 Support', 'text' => 'Help whenever you need it', 'icon' => '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="2" y="14" width="5" height="6" rx="2"/><rect x="17" y="14" width="5" height="6" rx="2"/>'],
    ];
@endphp

<x-public-layout>
    {{-- The main page heading stays for search engines and screen readers, but is not drawn. --}}
    <h1 class="sr-only">{{ __('Game top-up, delivered in minutes') }}</h1>

    @if (count($slides) > 0)
        @include('site._banner-slider', ['slides' => $slides])
    @else
        {{-- No banner uploaded yet: a drawn welcome panel in the theme colours. --}}
        <section class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <div class="kt-hero">
                <div class="kt-hero-text">
                    <p class="kt-hero-brand kt-gold-text">{{ $site->siteName() }}</p>
                    <p class="kt-hero-ribbon">{{ __('Game top-up platform') }}</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach (array_slice($features, 0, 2) as $feature)
                            <span class="kt-hero-chip">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $feature['icon'] !!}</svg>
                                {{ __($feature['title']) }}
                            </span>
                        @endforeach
                        <span class="kt-hero-chip">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $features[3]['icon'] !!}</svg>
                            {{ __('24/7 Support') }}
                        </span>
                    </div>
                    <a href="{{ route('games.index') }}" class="kt-btn-gold mt-6">{{ __('Top up now') }} →</a>
                </div>
                <div class="kt-hero-art" aria-hidden="true">
                    @foreach ($games->filter(fn ($g) => $g->logoUrl())->take(3) as $i => $g)
                        <img src="{{ $g->logoUrl() }}" alt="" class="kt-hero-logo gg-float" style="animation-delay: -{{ $i * 1.6 }}s">
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($marquee = $site->marquee())
        @include('site._marquee', ['text' => $marquee])
    @endif

    {{-- Phones: four big shortcuts under the banner. --}}
    <nav class="mx-auto grid max-w-7xl grid-cols-4 gap-2 px-4 pt-4 md:hidden" aria-label="{{ __('Shortcuts') }}">
        @foreach ([
            ['Top Up', route('games.index'), '<rect x="2" y="7" width="20" height="11" rx="5"/><path d="M7 11v3M5.5 12.5h3"/><circle cx="16" cy="11.5" r="1"/><circle cx="18" cy="13.5" r="1"/>'],
            ['Wallet', auth()->check() ? route('wallet.index') : route('login'), '<rect x="2" y="6" width="20" height="14" rx="3"/><path d="M2 10h20"/><circle cx="17" cy="15" r="1.3"/>'],
            ['History', auth()->check() ? route('orders.index') : route('login'), '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
            ['Support', route('contact'), '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="2" y="14" width="5" height="6" rx="2"/><rect x="17" y="14" width="5" height="6" rx="2"/>'],
        ] as $i => [$label, $href, $icon])
            <a href="{{ $href }}" @class(['kt-shortcut', 'is-first' => $i === 0])>
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                <span>{{ __($label) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($games->isNotEmpty())
        {{-- Quick game picker. --}}
        <nav class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8" aria-label="{{ __('Games') }}">
            <div class="kt-cats">
                <a href="{{ route('games.index') }}" class="kt-cat is-active">
                    <span class="kt-cat-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>
                    </span>
                    <span class="kt-cat-name">{{ __('All Games') }}</span>
                </a>
                @foreach ($games->take(7) as $game)
                    <a href="{{ route('games.show', $game->slug) }}" class="kt-cat">
                        <span class="kt-cat-icon">
                            @if ($game->logoUrl())
                                <img src="{{ $game->logoUrl() }}" alt="" loading="lazy">
                            @else
                                <span class="text-xl font-bold">{{ mb_substr($game->name, 0, 1) }}</span>
                            @endif
                        </span>
                        <span class="kt-cat-name">{{ $game->name }}</span>
                    </a>
                @endforeach
                <a href="{{ route('games.index') }}" class="kt-cat">
                    <span class="kt-cat-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg>
                    </span>
                    <span class="kt-cat-name">{{ __('More') }}</span>
                </a>
            </div>
        </nav>
    @endif

    @if ($promo = $site->promo())
        {{-- Promotion banner uploaded in Admin > Site settings. --}}
        <section class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
            @if ($promo['link'])
                <a href="{{ $promo['link'] }}" class="kt-promo block"><img src="{{ $promo['url'] }}" alt="{{ __('Promotion') }}" loading="lazy"></a>
            @else
                <div class="kt-promo"><img src="{{ $promo['url'] }}" alt="{{ __('Promotion') }}" loading="lazy"></div>
            @endif
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="kt-section-title">{{ __('Popular games') }}</h2>
            <a href="{{ route('games.index') }}" class="kt-btn-ghost !px-3 !py-1 text-sm">{{ __('View all') }} →</a>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            @forelse ($games as $game)
                @include('site._game-card', ['game' => $game])
            @empty
                <p class="col-span-full text-sm text-gray-400">{{ __('Games are coming soon.') }}</p>
            @endforelse
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-4 px-4 pb-8 sm:px-6 lg:grid-cols-[1.4fr_1fr] lg:px-8">
        {{-- Latest completed orders: masked name, game and package only. --}}
        <div class="kt-panel">
            <h2 class="kt-section-title mb-3">{{ __('Recent top-ups') }}</h2>
            @forelse ($recent as $r)
                <div class="kt-recent">
                    <span class="kt-recent-dot" aria-hidden="true"></span>
                    <p class="min-w-0 flex-1 truncate"><strong>{{ $r['name'] }}</strong> · {{ $r['game'] }} · <span class="kt-recent-pack">{{ $r['package'] }}</span></p>
                    <time class="kt-recent-time" datetime="{{ $r['at']->toIso8601String() }}">{{ $r['at']->diffForHumans() }}</time>
                </div>
            @empty
                <p class="text-sm text-gray-400">{{ __('The latest top-ups will show here.') }}</p>
            @endforelse
        </div>

        <div class="kt-panel">
            <h2 class="kt-section-title mb-3">{{ __('Payment methods') }}</h2>
            <div class="flex flex-wrap gap-2">
                <span class="kt-pay kt-pay-khqr">KHQR</span>
                <span class="kt-pay">ABA</span>
                <span class="kt-pay">ACLEDA</span>
                <span class="kt-pay">Wing</span>
                <span class="kt-pay">Bakong</span>
                <span class="kt-pay">{{ __('Wallet') }}</span>
            </div>
            <p class="mt-3 text-sm text-gray-400">{{ __('Scan one KHQR code with any Cambodian banking app, or pay from your wallet balance.') }}</p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 pb-10 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($features as $feature)
                <div class="kt-feature">
                    <span class="kt-feature-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $feature['icon'] !!}</svg>
                    </span>
                    <div>
                        <p class="kt-feature-title">{{ __($feature['title']) }}</p>
                        <p class="kt-feature-text">{{ __($feature['text']) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <style>
        .kt-hero { position: relative; display: grid; grid-template-columns: 1fr; gap: 1rem; overflow: hidden; padding: 2rem 1.5rem; border-radius: 1.25rem;
            background: radial-gradient(600px 320px at 85% 30%, rgba(213, 0, 255, .38), transparent 70%), radial-gradient(500px 300px at 10% 100%, rgba(128, 0, 255, .35), transparent 70%), linear-gradient(135deg, #2a0a4e, #14032a);
            border: 1px solid rgba(196, 167, 255, .45); box-shadow: 0 0 50px rgba(124, 58, 237, .4); }
        @media (min-width: 768px) { .kt-hero { grid-template-columns: 1.2fr 1fr; padding: 3rem; } }
        .kt-hero-brand { font-size: clamp(2.2rem, 7vw, 4.2rem); line-height: 1; font-weight: 900; letter-spacing: .03em; text-transform: uppercase; filter: drop-shadow(0 4px 14px rgba(245, 179, 1, .35)); }
        .kt-hero-tagline { margin-top: .6rem; font-size: clamp(1rem, 2.4vw, 1.35rem); font-weight: 700; color: #f4ecff; }
        .kt-hero-art { position: relative; display: none; min-height: 220px; }
        @media (min-width: 768px) { .kt-hero-art { display: block; } }
        .kt-hero-logo { position: absolute; width: 120px; height: 120px; object-fit: cover; border-radius: 1.5rem; border: 2px solid rgba(255, 213, 74, .6); box-shadow: 0 0 35px rgba(192, 38, 211, .6); }
        .kt-hero-logo:nth-child(1) { left: 12%; top: 12%; width: 150px; height: 150px; }
        .kt-hero-logo:nth-child(2) { right: 8%; top: 0; }
        .kt-hero-logo:nth-child(3) { right: 22%; bottom: 0; width: 100px; height: 100px; }

        .kt-hero-ribbon { display: inline-block; margin-top: .9rem; padding: .45rem 1.4rem; font-size: clamp(.95rem, 2.2vw, 1.35rem); font-weight: 900; letter-spacing: .04em; text-transform: uppercase; color: #fff;
            background: linear-gradient(90deg, #8000ff, #d500ff); clip-path: polygon(4% 0, 100% 0, 96% 100%, 0 100%); box-shadow: 0 0 25px rgba(192, 38, 211, .5); }
        .kt-hero-chip { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem .9rem; border-radius: .9rem; font-size: .85rem; font-weight: 700; color: #f4ecff;
            background: rgba(18, 5, 46, .55); border: 1px solid rgba(196, 167, 255, .35); }
        .kt-hero-chip svg { color: var(--c-primary, #f5b301); }

        .kt-shortcut { display: flex; flex-direction: column; align-items: center; gap: .35rem; padding: .75rem .2rem; border-radius: 1rem; font-size: .72rem; font-weight: 700; color: #f4ecff; text-decoration: none;
            background: rgba(36, 16, 79, .75); border: 1px solid rgba(196, 167, 255, .3); }
        .kt-shortcut svg { color: var(--c-primary, #f5b301); }
        .kt-shortcut.is-first { background: linear-gradient(180deg, rgba(168, 85, 247, .6), rgba(109, 40, 217, .6)); border-color: rgba(216, 180, 254, .6); box-shadow: 0 0 16px rgba(168, 85, 247, .4); }
        .kt-shortcut.is-first svg { color: #fff; }

        .kt-cats { display: flex; gap: .75rem; overflow-x: auto; padding: .8rem; border-radius: 1.25rem; background: rgba(18, 5, 46, .55); border: 1px solid rgba(167, 139, 250, .22); scrollbar-width: none; }
        .kt-cats::-webkit-scrollbar { display: none; }
        .kt-promo { overflow: hidden; border-radius: 1.25rem; border: 1px solid rgba(213, 0, 255, .45); box-shadow: 0 0 22px rgba(213, 0, 255, .25); }
        .kt-promo img { display: block; width: 100%; height: auto; aspect-ratio: 40 / 9; object-fit: cover; transition: transform .3s ease; }
        a.kt-promo:hover img { transform: scale(1.015); }
        .kt-cat { flex: 1 0 96px; max-width: 140px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .45rem; padding: .8rem .4rem; border-radius: 1rem; text-decoration: none;
            background: rgba(52, 24, 110, .55); border: 1px solid rgba(196, 167, 255, .28); transition: border-color .15s, box-shadow .15s, transform .15s; }
        .kt-cat:hover { transform: translateY(-2px); border-color: var(--c-primary); box-shadow: 0 0 18px rgba(245, 179, 1, .3); }
        .kt-cat.is-active { background: linear-gradient(180deg, rgba(168, 85, 247, .65), rgba(109, 40, 217, .65)); border-color: rgba(216, 180, 254, .7); box-shadow: 0 0 20px rgba(168, 85, 247, .45); }
        .kt-cat-icon { width: 46px; height: 46px; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: .8rem; color: #e9ddff; }
        .kt-cat-icon img { width: 100%; height: 100%; object-fit: cover; }
        .kt-cat-name { width: 100%; text-align: center; font-size: .78rem; font-weight: 700; line-height: 1.15; color: #f4ecff; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

        .kt-panel { padding: 1.1rem 1.2rem; border-radius: 1.25rem; background: rgba(36, 16, 79, .7); border: 1px solid rgba(167, 139, 250, .25); }
        .kt-recent { display: flex; align-items: center; gap: .6rem; padding: .5rem 0; font-size: .85rem; color: #d8ccff; border-top: 1px solid rgba(167, 139, 250, .15); }
        .kt-recent:first-of-type { border-top: 0; }
        .kt-recent strong { color: #fff; }
        .kt-recent-pack { color: #ffd54a; font-weight: 700; }
        .kt-recent-dot { width: .5rem; height: .5rem; flex: none; border-radius: 9999px; background: #22c55e; box-shadow: 0 0 8px #22c55e; }
        .kt-recent-time { flex: none; font-size: .75rem; color: #a78bfa; }
        .kt-pay { display: inline-flex; align-items: center; padding: .45rem .85rem; border-radius: .7rem; font-size: .8rem; font-weight: 800; letter-spacing: .03em; color: #f4ecff;
            background: rgba(255, 255, 255, .06); border: 1px solid rgba(196, 167, 255, .35); }
        .kt-pay-khqr { color: #fff; background: #e1232e; border-color: #e1232e; }
        .kt-feature { display: flex; align-items: center; gap: .75rem; padding: 1rem; border-radius: 1rem; background: rgba(36, 16, 79, .7); border: 1px solid rgba(167, 139, 250, .25); }
        .kt-feature-icon { flex: none; width: 46px; height: 46px; display: flex; align-items: center; justify-content: center; border-radius: 9999px; color: #ffc107; background: radial-gradient(circle, #2a0a4e, #14032a); border: 1px solid rgba(168, 76, 255, .7); box-shadow: 0 0 14px rgba(128, 0, 255, .45); }
        .kt-feature-title { font-weight: 800; font-size: .9rem; color: #f4ecff; }
        .kt-feature-text { font-size: .75rem; color: #c4b5fd; }
    </style>
</x-public-layout>
