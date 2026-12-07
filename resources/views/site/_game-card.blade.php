<a href="{{ route('games.show', $game->slug) }}" class="kt-game group">
    <div class="kt-game-media">
        @if ($game->bannerUrl())
            <img src="{{ $game->bannerUrl() }}" alt="{{ $game->name }}" loading="lazy">
        @elseif ($game->catalogImageUrl())
            <img src="{{ $game->catalogImageUrl() }}" alt="{{ $game->name }}" loading="lazy">
        @else
            <div class="kt-game-initial">{{ mb_substr($game->name, 0, 1) }}</div>
        @endif
        <div class="kt-game-shade"></div>
        <div class="kt-game-info">
            <h3 class="kt-game-name">{{ $game->name }}</h3>
            @if ($game->min_price !== null)
                <p class="kt-game-price">{{ __('From') }} <span>{{ \App\Support\Money::display((string) $game->min_price) }}</span></p>
            @else
                <p class="kt-game-price is-soon">{{ __('Coming soon') }}</p>
            @endif
        </div>
    </div>
</a>
@once
    <style>
        .kt-game { display: block; overflow: hidden; border-radius: 1rem; text-decoration: none; background: #2a1259; border: 1px solid rgba(196, 167, 255, .3); transition: transform .2s, border-color .2s, box-shadow .2s; }
        .kt-game:hover { transform: translateY(-3px); border-color: var(--c-primary, #f5b301); box-shadow: 0 0 28px rgba(245, 179, 1, .3); }
        .kt-game-media { position: relative; aspect-ratio: 4 / 5; background: radial-gradient(circle at 50% 30%, #4c1d95, #24104f); }
        @media (min-width: 640px) { .kt-game-media { aspect-ratio: 1 / 1; } }
        .kt-game-media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .35s; }
        .kt-game:hover .kt-game-media img { transform: scale(1.06); }
        .kt-game-initial { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 900; color: rgba(255, 213, 74, .7); }
        .kt-game-shade { position: absolute; inset: 0; background: linear-gradient(180deg, transparent 45%, rgba(13, 3, 34, .92) 100%); }
        .kt-game-info { position: absolute; left: 0; right: 0; bottom: 0; padding: .75rem; }
        .kt-game-name { font-weight: 800; font-size: .95rem; line-height: 1.2; color: #fff; text-shadow: 0 2px 6px rgba(0, 0, 0, .6); }
        .kt-game-price { margin-top: .2rem; font-size: .75rem; color: #d8ccff; }
        .kt-game-price span { font-weight: 800; color: #ffd54a; }
        .kt-game-price.is-soon { color: #a78bfa; }
    </style>
@endonce
