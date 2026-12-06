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
                    <p class="kt-hero-tagline">{{ __('Fast and safe game top-up') }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span class="kt-chip">⚡ {{ __('Instant') }}</span>
                        <span class="kt-chip">🛡️ {{ __('Secure') }}</span>
                        <span class="kt-chip">🕐 24/7</span>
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
            </div>
        </nav>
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
            background: radial-gradient(600px 300px at 85% 30%, rgba(192, 38, 211, .45), transparent 70%), radial-gradient(500px 300px at 10% 100%, rgba(245, 179, 1, .18), transparent 70%), linear-gradient(135deg, #2a0f63, #1a0840);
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

        .kt-cats { display: flex; gap: .75rem; overflow-x: auto; padding-bottom: .4rem; scrollbar-width: none; }
        .kt-cats::-webkit-scrollbar { display: none; }
        .kt-cat { flex: none; width: 84px; display: flex; flex-direction: column; align-items: center; gap: .4rem; text-decoration: none; }
        .kt-cat-icon { width: 64px; height: 64px; display: flex; align-items: center; justify-content: center; overflow: hidden; border-radius: 1.1rem; color: #e9ddff;
            background: rgba(52, 24, 110, .7); border: 1px solid rgba(196, 167, 255, .35); transition: border-color .15s, box-shadow .15s; }
        .kt-cat-icon img { width: 100%; height: 100%; object-fit: cover; }
        .kt-cat:hover .kt-cat-icon, .kt-cat.is-active .kt-cat-icon { border-color: var(--c-primary); box-shadow: 0 0 18px rgba(245, 179, 1, .35); }
        .kt-cat.is-active .kt-cat-icon { background: linear-gradient(180deg, #ffd54a, #f5a300); color: #1a0a00; }
        .kt-cat-name { width: 100%; text-align: center; font-size: .72rem; font-weight: 600; color: #e9ddff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .kt-feature { display: flex; align-items: center; gap: .75rem; padding: 1rem; border-radius: 1rem; background: rgba(36, 16, 79, .7); border: 1px solid rgba(167, 139, 250, .25); }
        .kt-feature-icon { flex: none; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: .9rem; color: #1a0a00; background: linear-gradient(180deg, #ffd54a, #f5a300); }
        .kt-feature-title { font-weight: 800; font-size: .9rem; color: #f4ecff; }
        .kt-feature-text { font-size: .75rem; color: #c4b5fd; }
    </style>
</x-public-layout>
