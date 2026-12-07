@props([
    'imgClass' => 'h-9 w-auto',
    'textClass' => 'text-lg font-bold',
    'mark' => true,
    'markClass' => 'h-8',
])

@php
    $brand = app(\App\Services\SiteSettings::class);
    $logo = $brand->logoUrl();
@endphp

@if ($logo)
    <img src="{{ $logo }}" alt="{{ $brand->siteName() }}" {{ $attributes->merge(['class' => $imgClass.' block object-contain']) }}>
@else
    <span class="inline-flex items-center gap-2">
        @if ($mark)
            {{-- Drawn mark: a game controller under a small crown, in the theme's purple and gold. --}}
            <svg viewBox="0 0 48 40" class="{{ $markClass }} w-auto flex-none" aria-hidden="true" focusable="false">
                <defs>
                    <linearGradient id="kt-mark-pad" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#f0abfc"/><stop offset="1" stop-color="#a21caf"/></linearGradient>
                    <linearGradient id="kt-mark-crown" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fff3b0"/><stop offset="1" stop-color="#f59e0b"/></linearGradient>
                </defs>
                <path d="M15 11 L18 3 L24 8 L30 3 L33 11 Z" fill="url(#kt-mark-crown)"/>
                <path d="M12 14h24c6 0 9 6 10 13 .8 5-3 9-7 6l-5-4H14l-5 4c-4 3-7.8-1-7-6C3 20 6 14 12 14z" fill="url(#kt-mark-pad)"/>
                <path d="M12 20v6M9 23h6" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>
                <circle cx="33" cy="21" r="2" fill="#fff"/><circle cx="37" cy="25" r="2" fill="#fde68a"/>
            </svg>
        @endif
        <span {{ $attributes->merge(['class' => $textClass.' site-brand-text']) }}>{{ $brand->siteName() }}</span>
    </span>
@endif
