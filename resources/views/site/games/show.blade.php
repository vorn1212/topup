<x-public-layout :title="$game->seoTitle()"
                 :description="$game->seoDescription()"
                 :image="$game->seoImage()">
    @if ($game->bannerUrl())
        <div class="mx-auto max-w-5xl px-4 pt-4 sm:px-6 lg:px-8">
            <div class="h-40 w-full overflow-hidden rounded-2xl sm:h-64" style="border: 1px solid rgba(196, 167, 255, .45); box-shadow: 0 0 40px rgba(124, 58, 237, .4);">
                <img src="{{ $game->bannerUrl() }}" alt="{{ $game->name }}" class="h-full w-full object-cover">
            </div>
        </div>
    @endif

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex items-center gap-4">
            @if ($game->catalogImageUrl())
                <img src="{{ $game->catalogImageUrl() }}" alt="" class="h-16 w-16 rounded-2xl object-cover" style="border: 2px solid rgba(255, 213, 74, .6); box-shadow: 0 0 20px rgba(192, 38, 211, .5);">
            @endif
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">{{ __(':game Top-Up', ['game' => $game->name]) }}</h1>
                <nav class="text-xs text-gray-500">
                    <a href="{{ route('games.index') }}" class="hover:underline">{{ __('Games') }}</a> / {{ $game->name }}
                </nav>
            </div>
        </div>

        @if (filled($game->description))
            <p class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $game->description }}</p>
        @endif

        <h2 class="kt-section-title mb-3 mt-8">{{ __('Choose a package') }}</h2>

        @if ($luckyBoxes->isNotEmpty())
            <h3 class="kt-pkg-group">🎁 {{ __('Lucky boxes') }}</h3>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                @foreach ($luckyBoxes as $box)
                    <a href="{{ route('games.topup', [$game->slug, 'box' => $box->id]) }}"
                       class="kt-lucky-card group flex items-center justify-between gap-2 rounded-2xl bg-white p-3 text-left text-gray-900 no-underline shadow-sm ring-1 ring-gray-200 transition hover:-translate-y-0.5 hover:ring-indigo-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 sm:gap-3 sm:p-4">
                        <div class="min-w-0">
                            <p class="kt-pkg-name break-words">{{ $box->name }}</p>
                            @if (filled($box->description))
                                <p class="text-xs text-gray-500">{{ $box->description }}</p>
                            @endif
                            <p class="kt-pkg-price">{{ \App\Support\Money::display((string) $box->price) }}</p>
                            <span class="kt-btn-gold kt-pkg-btn">{{ __('Try your luck') }}</span>
                        </div>
                        <span class="kt-lucky-gift" aria-hidden="true">🎁</span>
                    </a>
                @endforeach
            </div>
        @endif

        @forelse ($packageGroups as $group)
        @if ($group['label'])
            <h3 class="kt-pkg-group">{{ __($group['label']) }}</h3>
        @endif
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            @foreach ($group['products'] as $product)
                @if ($product->is_available)
                    <a href="{{ route('games.topup', [$game->slug, 'product' => $product->id]) }}"
                       class="group flex items-center justify-between gap-2 rounded-2xl bg-white p-3 text-left text-gray-900 no-underline shadow-sm ring-1 ring-gray-200 transition hover:-translate-y-0.5 hover:ring-indigo-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 sm:gap-3 sm:p-4">
                    <div class="min-w-0">
                        <p class="kt-pkg-name break-words">{{ $product->name }}</p>
                        @if (filled($product->description))
                            <p class="text-xs text-gray-500">{{ $product->description }}</p>
                        @endif
                        <p class="kt-pkg-price">{{ \App\Support\Money::display((string) $product->selling_price, $product->currency) }}</p>
                        <span class="kt-btn-gold kt-pkg-btn">{{ __('Top up') }}</span>
                    </div>
                    <x-package-icon :url="$product->iconUrl($game)" class="kt-pack-icon" />
                    </a>
                @else
                    <div class="flex items-center justify-between gap-2 rounded-2xl bg-white p-3 opacity-60 shadow-sm ring-1 ring-gray-200 sm:gap-3 sm:p-4">
                        <div class="min-w-0">
                            <p class="kt-pkg-name break-words">{{ $product->name }}</p>
                            @if (filled($product->description))
                                <p class="text-xs text-gray-500">{{ $product->description }}</p>
                            @endif
                            <p class="kt-pkg-price">{{ \App\Support\Money::display((string) $product->selling_price, $product->currency) }}</p>
                            <span class="mt-1 inline-block text-xs text-gray-400">{{ __('Unavailable') }}</span>
                        </div>
                        <x-package-icon :url="$product->iconUrl($game)" class="kt-pack-icon" />
                    </div>
                @endif
            @endforeach
        </div>
        @empty
            <p class="text-sm text-gray-500">{{ __('Packages are coming soon.') }}</p>
        @endforelse
    </div>

    <style>
        /* Package icons: bigger on phones so they are easy to see, full size from tablets up. */
        .kt-pack-icon { width: 3.75rem; height: 3.75rem; flex-shrink: 0; }
        @media (min-width: 640px) { .kt-pack-icon { width: 4.5rem; height: 4.5rem; } }

        .kt-pkg-group { margin: 1.5rem 0 .65rem; font-size: 1rem; font-weight: 700; color: #f4ecff; }
        .kt-section-title + .kt-pkg-group { margin-top: 0; }
        .kt-lucky-card { border: 1px solid rgba(255, 213, 74, .45); }
        .kt-lucky-gift { flex-shrink: 0; font-size: 2.6rem; line-height: 1; }
        @media (min-width: 640px) { .kt-lucky-gift { font-size: 3.2rem; } }

        /* Package card text: bold yellow name, small white price, compact button. */
        .kt-pkg-name { font-size: .9rem; font-weight: 800; line-height: 1.3; color: var(--kt-gold-2, #ffd54a) !important; }
        .kt-pkg-price { margin-top: .2rem; font-size: .8rem; font-weight: 600; color: #fff !important; }
        .kt-btn-gold.kt-pkg-btn { margin-top: .4rem; padding: .25rem .7rem; border-radius: .5rem; font-size: .7rem; line-height: 1.2; }
        @media (min-width: 640px) {
            .kt-pkg-name { font-size: 1rem; }
            .kt-pkg-price { font-size: .85rem; }
        }
    </style>
</x-public-layout>
