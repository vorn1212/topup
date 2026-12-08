{{--
    Home page banner slider. Pure CSS (no JavaScript): the pictures fade into each other automatically,
    it pauses while the mouse is over it, and it stays still for visitors who asked for less motion.
    Receives $slides = SiteSettings::slides(). Shows nothing when no picture has been uploaded.
--}}
@php
    $count = count($slides);
    $seconds = 5;                                  // how long each picture stays
    $total = $count * $seconds;                    // length of one full round
    $share = round(100 / max(1, $count), 3);       // part of the round that belongs to one picture (%)
    $fade = 2;                                     // cross-fade length (% of the round)
    $fadeEnd = round(min(99.9, $share + $fade), 3);
@endphp

@if ($count > 0)
    <style>
        /* The box and its height are plain CSS on purpose: they must work without rebuilding the Tailwind stylesheet. */
        .gg-slider { position: relative; width: 100%; aspect-ratio: 8 / 3; min-height: 120px; overflow: hidden; background: #1d0a47; border-radius: .75rem; box-shadow: 0 0 45px rgba(124, 58, 237, .45), 0 10px 25px rgba(0, 0, 0, .35); outline: 1px solid rgba(196, 167, 255, .45); }
        @media (min-width: 768px) { .gg-slider { aspect-ratio: 7 / 2; } }
        @media (min-width: 640px) { .gg-slider { border-radius: 1.25rem; } }
        .gg-slider .gg-slide { position: absolute; inset: 0; display: block; opacity: 0; pointer-events: none; }
        .gg-slider .gg-slide.gg-static { opacity: 1; pointer-events: auto; }
        .gg-slider .gg-slide img { width: 100%; height: 100%; object-fit: cover; object-position: center 40%; display: block; }
        .gg-slider .gg-dots { position: absolute; left: 0; right: 0; bottom: .5rem; display: flex; justify-content: center; gap: .4rem; pointer-events: none; }
        .gg-slider .gg-dot { width: .5rem; height: .5rem; border-radius: 9999px; background: #fff; opacity: .35; box-shadow: 0 0 4px rgba(0, 0, 0, .6); }
        @if ($count > 1)
        .gg-slider .gg-slide { animation: ggslide {{ $total }}s linear infinite both; }
        .gg-slider .gg-dot { animation: ggdot {{ $total }}s linear infinite both; }
        .gg-slider:hover .gg-slide, .gg-slider:hover .gg-dot { animation-play-state: paused; }
        @keyframes ggslide {
            0% { opacity: 0; pointer-events: none; }
            {{ $fade }}% { opacity: 1; pointer-events: auto; }
            {{ $share }}% { opacity: 1; pointer-events: auto; }
            {{ $fadeEnd }}% { opacity: 0; pointer-events: none; }
            100% { opacity: 0; pointer-events: none; }
        }
        @keyframes ggdot {
            0% { opacity: .35; transform: scale(1); }
            0.01% { opacity: 1; transform: scale(1.3); }
            {{ $share }}% { opacity: 1; transform: scale(1.3); }
            {{ round($share + 0.01, 3) }}% { opacity: .35; transform: scale(1); }
            100% { opacity: .35; transform: scale(1); }
        }
        .gg-slider .gg-arrow { position: absolute; top: 50%; z-index: 2; display: grid; place-items: center; width: 2.4rem; height: 2.4rem; margin-top: -1.2rem; border-radius: 9999px; color: #fff; background: rgba(16, 0, 32, .55); border: 1px solid rgba(213, 0, 255, .6); box-shadow: 0 0 12px rgba(213, 0, 255, .35); cursor: pointer; transition: background .2s, transform .2s; }
        .gg-slider .gg-arrow[hidden] { display: none; }
        .gg-slider .gg-arrow:hover { background: rgba(128, 0, 255, .75); transform: scale(1.08); }
        .gg-slider .gg-arrow:focus-visible { outline: 2px solid #ffc107; outline-offset: 2px; }
        .gg-slider .gg-prev { left: .6rem; }
        .gg-slider .gg-next { right: .6rem; }
        @media (min-width: 640px) { .gg-slider .gg-arrow { width: 2.9rem; height: 2.9rem; margin-top: -1.45rem; } .gg-slider .gg-prev { left: 1rem; } .gg-slider .gg-next { right: 1rem; } }
        @media (prefers-reduced-motion: reduce) {
            .gg-slider .gg-arrow { display: none; }
            .gg-slider .gg-slide, .gg-slider .gg-dot { animation: none !important; }
            .gg-slider .gg-slide:first-child { opacity: 1; pointer-events: auto; }
            .gg-slider .gg-dot:first-child { opacity: 1; }
        }
        @endif
    </style>

    <section class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8" style="max-width: 80rem; margin-left: auto; margin-right: auto; padding-top: 1rem;" aria-roledescription="carousel" aria-label="{{ config('app.name') }}">
        <div class="gg-slider">
            @foreach ($slides as $i => $slide)
                @php
                    $slideClass = 'gg-slide'.($count === 1 ? ' gg-static' : '');
                    $delay = 'animation-delay: '.($i * $seconds).'s';
                @endphp
                @if ($slide['link'])
                    <a href="{{ $slide['link'] }}" class="{{ $slideClass }}" style="{{ $delay }}">
                        <img src="{{ $slide['url'] }}" alt="{{ config('app.name') }}" decoding="async" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                    </a>
                @else
                    <div class="{{ $slideClass }}" style="{{ $delay }}">
                        <img src="{{ $slide['url'] }}" alt="{{ config('app.name') }}" decoding="async" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                    </div>
                @endif
            @endforeach

            @include('site._banner-telegram')

            @if ($count > 1)
                <div class="gg-dots" aria-hidden="true">
                    @foreach ($slides as $i => $slide)
                        <span class="gg-dot" style="animation-delay: {{ $i * $seconds }}s"></span>
                    @endforeach
                </div>

                <button type="button" class="gg-arrow gg-prev" data-gg-step="-1" aria-label="{{ __('Previous slide') }}" hidden>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
                <button type="button" class="gg-arrow gg-next" data-gg-step="1" aria-label="{{ __('Next slide') }}" hidden>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                </button>
            @endif
        </div>
    </section>

    @if ($count > 1)
        {{-- The arrows only re-time the CSS animation, so the slider still works without JavaScript (the arrows then stay hidden). --}}
        <script>
            (() => {
                const slider = document.currentScript.previousElementSibling.querySelector('.gg-slider');
                const slides = [...slider.querySelectorAll('.gg-slide')];
                const dots = [...slider.querySelectorAll('.gg-dot')];
                const count = slides.length, seconds = {{ $seconds }};
                let base = 0;

                const current = () => {
                    const anim = slides[0].getAnimations()[0];
                    const elapsed = anim && anim.currentTime !== null ? anim.currentTime / 1000 : 0;
                    return (base + Math.floor(elapsed / seconds)) % count;
                };

                const show = (index) => {
                    base = ((index % count) + count) % count;
                    [slides, dots].forEach((list) => list.forEach((el, i) => {
                        el.style.animation = 'none';
                        void el.offsetWidth;
                        el.style.animation = '';
                        el.style.animationDelay = (((i - base + count) % count) * seconds) + 's';
                    }));
                };

                slider.querySelectorAll('[data-gg-step]').forEach((button) => {
                    button.hidden = false;
                    button.addEventListener('click', () => show(current() + Number(button.dataset.ggStep)));
                });
            })();
        </script>
    @endif
@endif
