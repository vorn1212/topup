{{-- Phone bottom menu (hidden from 768px wide). Signed-out visitors are sent to log in for the wallet, history and account. --}}
@php
    $signedIn = auth()->check();
    $items = [
        ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home'),
            'icon' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>'],
        ['label' => 'Games', 'href' => route('games.index'), 'active' => request()->routeIs('games.*'),
            'icon' => '<rect x="2" y="7" width="20" height="11" rx="5"/><path d="M7 11v3M5.5 12.5h3"/><circle cx="16" cy="11.5" r="1"/><circle cx="18" cy="13.5" r="1"/>'],
        ['label' => 'Wallet', 'href' => $signedIn ? route('wallet.index') : route('login'), 'active' => request()->routeIs('wallet.*'),
            'icon' => '<rect x="2" y="6" width="20" height="14" rx="3"/><path d="M2 10h20"/><circle cx="17" cy="15" r="1.3"/>'],
        ['label' => 'History', 'href' => $signedIn ? route('orders.index') : route('login'), 'active' => request()->routeIs('orders.*'),
            'icon' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        ['label' => 'Account', 'href' => $signedIn ? route('dashboard') : route('login'), 'active' => request()->routeIs('dashboard', 'profile.*', 'login', 'register'),
            'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>'],
    ];
@endphp
<nav class="kt-bottom-nav" aria-label="{{ __('Menu') }}">
    @foreach ($items as $item)
        <a href="{{ $item['href'] }}" @class(['is-active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
            <span>{{ __($item['label']) }}</span>
        </a>
    @endforeach
</nav>
