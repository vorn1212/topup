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
    <img src="{{ asset($mark ? 'art/we-logo-v1.png' : 'art/we-icon-v1.png') }}"
         alt="{{ $brand->siteName() }}"
         {{ $attributes->merge(['class' => $imgClass.' block object-contain']) }}>
@endif
