@php
    use App\Support\Money;

    // ---- Sales chart: one point per day, drawn as an SVG on the server (no chart library).
    $chartW = 640; $chartH = 220; $padL = 46; $padB = 26; $padT = 12; $padR = 12;
    $values = $daily->map(fn ($d) => (float) $d['revenue'])->values();
    $max = max(1.0, (float) $values->max());
    $step = $max > 0 ? pow(10, floor(log10($max))) : 1;
    $top = ceil($max / $step) * $step;               // a round number above the highest day
    $n = max(1, $values->count() - 1);
    $x = fn (int $i) => $padL + ($chartW - $padL - $padR) * $i / $n;
    $y = fn (float $v) => $padT + ($chartH - $padT - $padB) * (1 - $v / $top);
    $points = $values->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->implode(' ');
    $area = $values->isNotEmpty() ? 'M'.round($x(0), 1).','.($chartH - $padB).' L'.str_replace(' ', ' L', $points).' L'.round($x($values->count() - 1), 1).','.($chartH - $padB).' Z' : '';

    // ---- Orders by game: a donut made of circle segments.
    $palette = ['#a855f7', '#38bdf8', '#f5b301', '#f97316', '#22c55e', '#ec4899'];
    $gameTotal = max(1, (int) $games->sum('orders'));
    $circ = 2 * M_PI * 52;
    $offset = 0;

    $quick = array_filter([
        ['Add game', 'admin.games.create', 'games.manage', '<path d="M12 5v14M5 12h14"/>'],
        ['Add product', 'admin.products.create', 'products.manage', '<path d="M20 7l-8-4-8 4 8 4 8-4z"/><path d="M4 7v10l8 4 8-4V7"/>'],
        ['Set prices', 'admin.products.index', 'pricing.manage', '<path d="M20 12l-8 8-9-9V3h8l9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
        ['Add balance', 'admin.users.index', 'wallet.adjust', '<rect x="2" y="6" width="20" height="14" rx="3"/><path d="M2 10h20"/>'],
        ['Manage users', 'admin.users.index', 'users.view', '<circle cx="9" cy="8" r="4"/><path d="M2 21c1-4 4-6 7-6s6 2 7 6"/><path d="M17 11a3 3 0 100-6M22 21c-.5-2.5-2-4.2-4-5"/>'],
        ['Reports', 'admin.reports.index', 'reports.view', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    ], fn ($q) => auth()->user()->can($q[2]));
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Overview of your top-up platform') }}</p>
            </div>
            <span class="kt-chip">📅 {{ $from->format('M j') }} – {{ $to->format('M j, Y') }}</span>
        </div>
    </x-slot>
    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Headline cards --}}
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @if ($canSeeMoney)
                    <div class="kt-stat kt-stat-purple">
                        <p class="kt-stat-value">{{ Money::format($summary['revenue'], $currency) }}</p>
                        <p class="kt-stat-label">{{ __('Total sales (:days days)', ['days' => \App\Http\Controllers\Admin\DashboardController::DAYS]) }}</p>
                    </div>
                @endif
                @if ($canSeeOrders)
                    <div class="kt-stat kt-stat-blue">
                        <p class="kt-stat-value">{{ number_format(array_sum($orderStats)) }}</p>
                        <p class="kt-stat-label">{{ __('Total orders') }}</p>
                    </div>
                @endif
                <div class="kt-stat kt-stat-green">
                    <p class="kt-stat-value">{{ number_format($totalUsers) }}</p>
                    <p class="kt-stat-label">{{ __('Total users · :active active · :suspended suspended', ['active' => $activeUsers, 'suspended' => $suspendedUsers]) }}</p>
                </div>
                @if ($canSeeMoney)
                    <div class="kt-stat kt-stat-orange">
                        <p class="kt-stat-value">{{ Money::format($summary['profit'], $currency) }}</p>
                        <p class="kt-stat-label">{{ __('Total profit (:days days)', ['days' => \App\Http\Controllers\Admin\DashboardController::DAYS]) }}</p>
                    </div>
                @endif
            </div>

            @if ($canSeeOrders || $canSeeMoney)
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    @if ($canSeeOrders)
                        <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="kt-mini"><span>{{ __('Pending orders') }}</span><strong class="text-yellow-700">{{ number_format($orderStats['pending']) }}</strong></a>
                        <a href="{{ route('admin.orders.index', ['status' => 'completed']) }}" class="kt-mini"><span>{{ __('Successful orders') }}</span><strong class="text-green-700">{{ number_format($orderStats['completed']) }}</strong></a>
                        <a href="{{ route('admin.orders.index', ['status' => 'failed']) }}" class="kt-mini"><span>{{ __('Failed / refunded') }}</span><strong class="text-red-700">{{ number_format($orderStats['failed']) }}</strong></a>
                    @endif
                    @if ($canSeeMoney)
                        <div class="kt-mini"><span>{{ __('Customer wallets') }}</span><strong>{{ Money::format($summary['wallets_total'], $currency) }}</strong></div>
                    @endif
                </div>
            @endif

            @if ($canSeeMoney)
                <div class="grid gap-4 lg:grid-cols-[1.6fr_1fr]">
                    <div class="bg-white shadow-sm rounded-2xl p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-semibold text-gray-900">{{ __('Sales overview') }}</h3>
                            <a href="{{ route('admin.reports.index') }}" class="text-sm text-indigo-600 hover:underline">{{ __('Reports') }} →</a>
                        </div>
                        <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="w-full h-auto" role="img" aria-label="{{ __('Completed sales per day') }}">
                            <defs>
                                <linearGradient id="kt-area" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0" stop-color="#a855f7" stop-opacity=".55"/><stop offset="1" stop-color="#a855f7" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            @foreach ([0, .25, .5, .75, 1] as $f)
                                @php $gy = $y($top * $f); @endphp
                                <line x1="{{ $padL }}" x2="{{ $chartW - $padR }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="rgba(196,181,253,.15)"/>
                                <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#c4b5fd">{{ number_format($top * $f, $top < 10 ? 1 : 0) }}</text>
                            @endforeach
                            <path d="{{ $area }}" fill="url(#kt-area)"/>
                            <polyline points="{{ $points }}" fill="none" stroke="#c084fc" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
                            @foreach ($daily->values() as $i => $d)
                                <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y((float) $d['revenue']), 1) }}" r="4.5" fill="#f4ecff" stroke="#a855f7" stroke-width="2">
                                    <title>{{ \Illuminate\Support\Carbon::parse($d['day'])->format('M j') }}: {{ Money::format($d['revenue'], $currency) }} · {{ __(':count orders', ['count' => $d['orders']]) }}</title>
                                </circle>
                                <text x="{{ round($x($i), 1) }}" y="{{ $chartH - 6 }}" text-anchor="middle" font-size="11" fill="#c4b5fd">{{ \Illuminate\Support\Carbon::parse($d['day'])->format('M j') }}</text>
                            @endforeach
                        </svg>
                    </div>

                    <div class="bg-white shadow-sm rounded-2xl p-5">
                        <h3 class="mb-3 font-semibold text-gray-900">{{ __('Orders by game') }}</h3>
                        @if ($games->isEmpty())
                            <p class="text-sm text-gray-500">{{ __('No completed orders in the last :days days.', ['days' => \App\Http\Controllers\Admin\DashboardController::DAYS]) }}</p>
                        @else
                            <div class="flex flex-wrap items-center gap-5">
                                <svg viewBox="0 0 140 140" class="kt-orders-donut flex-none" width="144" height="144" role="img" aria-label="{{ __('Orders by game') }}">
                                    <circle cx="70" cy="70" r="52" fill="none" stroke="rgba(196,181,253,.12)" stroke-width="18"/>
                                    @foreach ($games as $i => $g)
                                        @php $len = $circ * $g['orders'] / $gameTotal; @endphp
                                        <circle cx="70" cy="70" r="52" fill="none" stroke="{{ $palette[$i % count($palette)] }}" stroke-width="18"
                                                stroke-dasharray="{{ round($len, 2) }} {{ round($circ - $len, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}" transform="rotate(-90 70 70)"/>
                                        @php $offset += $len; @endphp
                                    @endforeach
                                    <text x="70" y="68" text-anchor="middle" font-size="22" font-weight="800" fill="#f4ecff">{{ $games->sum('orders') }}</text>
                                    <text x="70" y="86" text-anchor="middle" font-size="11" fill="#c4b5fd">{{ __('orders') }}</text>
                                </svg>
                                <ul class="min-w-0 flex-1 space-y-1.5 text-sm">
                                    @foreach ($games as $i => $g)
                                        <li class="flex items-center gap-2">
                                            <span class="h-2.5 w-2.5 flex-none rounded-full" style="background: {{ $palette[$i % count($palette)] }}"></span>
                                            <span class="min-w-0 flex-1 truncate text-gray-700">{{ $g['name'] }}</span>
                                            <span class="font-semibold text-gray-900">{{ $g['orders'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="grid gap-4 lg:grid-cols-[1.6fr_1fr]">
                @if ($canSeeOrders)
                    <div class="bg-white shadow-sm rounded-2xl p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-semibold text-gray-900">{{ __('Recent orders') }}</h3>
                            <a href="{{ route('admin.orders.index') }}" class="text-sm text-indigo-600 hover:underline">{{ __('View all') }} →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500">
                                        <th class="py-2 pe-3">{{ __('Order') }}</th><th class="pe-3">{{ __('Customer') }}</th><th class="pe-3">{{ __('Game') }}</th><th class="pe-3">{{ __('Package') }}</th><th class="pe-3">{{ __('Amount') }}</th><th class="pe-3">{{ __('Status') }}</th><th>{{ __('Time') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentOrders as $order)
                                        <tr class="border-t">
                                            <td class="py-2 pe-3"><a href="{{ route('admin.orders.show', $order) }}" class="text-indigo-600 hover:underline">{{ $order->order_number }}</a></td>
                                            <td class="pe-3">{{ $order->user?->name }}</td>
                                            <td class="pe-3">
                                                <span class="flex items-center gap-2">
                                                    @if ($order->game?->logoUrl())<img src="{{ $order->game->logoUrl() }}" alt="" class="h-6 w-6 rounded-md object-cover">@endif
                                                    {{ $order->game_name }}
                                                </span>
                                            </td>
                                            <td class="pe-3">{{ $order->product_name }}</td>
                                            <td class="pe-3">{{ Money::format((string) $order->selling_price, $order->currency) }}</td>
                                            <td class="pe-3"><x-status-badge :status="$order->status->value" /></td>
                                            <td class="whitespace-nowrap text-gray-500">{{ $order->created_at->diffForHumans() }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="py-4 text-center text-gray-500">{{ __('No orders yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if ($quick)
                    <div class="bg-white shadow-sm rounded-2xl p-5">
                        <h3 class="mb-3 font-semibold text-gray-900">⚡ {{ __('Quick actions') }}</h3>
                        <div class="kt-quick-grid">
                            @foreach ($quick as [$label, $route, $perm, $icon])
                                <a href="{{ route($route) }}" class="kt-quick">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                                    <span>{{ __($label) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="bg-white shadow-sm rounded-2xl p-5">
                <h3 class="font-semibold text-gray-900 mb-3">{{ __('Staff') }}</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500">
                                <th class="py-2">{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($staff as $member)
                                <tr class="border-t">
                                    <td class="py-2">{{ $member->name }}</td>
                                    <td>{{ $member->email }}</td>
                                    <td>{{ __($member->role->label()) }}</td>
                                    <td><x-status-badge :status="$member->status->value" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .kt-orders-donut { display: block; width: 144px !important; height: 144px !important; min-width: 144px; max-width: 144px; flex: 0 0 144px; overflow: visible; }
        .kt-stat { position: relative; overflow: hidden; padding: 1.1rem 1.2rem; border-radius: 1.1rem; border: 1px solid; backdrop-filter: blur(6px); }
        .kt-stat-value { font-size: clamp(1.3rem, 2.6vw, 1.9rem); font-weight: 800; color: #fff; line-height: 1.15; }
        .kt-stat-label { margin-top: .25rem; font-size: .8rem; color: rgba(255, 255, 255, .78); }
        .kt-stat-purple { background: linear-gradient(135deg, rgba(147, 51, 234, .55), rgba(76, 29, 149, .5)); border-color: rgba(192, 132, 252, .6); box-shadow: 0 0 26px rgba(147, 51, 234, .35); }
        .kt-stat-blue { background: linear-gradient(135deg, rgba(37, 99, 235, .5), rgba(30, 27, 75, .5)); border-color: rgba(96, 165, 250, .6); box-shadow: 0 0 26px rgba(37, 99, 235, .3); }
        .kt-stat-green { background: linear-gradient(135deg, rgba(22, 163, 74, .5), rgba(20, 40, 40, .5)); border-color: rgba(74, 222, 128, .55); box-shadow: 0 0 26px rgba(22, 163, 74, .3); }
        .kt-stat-orange { background: linear-gradient(135deg, rgba(234, 88, 12, .55), rgba(60, 20, 20, .5)); border-color: rgba(251, 146, 60, .6); box-shadow: 0 0 26px rgba(234, 88, 12, .3); }
        .kt-mini { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .8rem 1rem; border-radius: .9rem; background: rgba(36, 16, 79, .72); border: 1px solid rgba(167, 139, 250, .22); font-size: .85rem; color: #c4b5fd; text-decoration: none; }
        .kt-mini strong { font-size: 1.1rem; color: #f4ecff; }
        a.kt-mini:hover { border-color: var(--c-primary); }
        .kt-quick-grid { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: .7rem; }
        @media (min-width: 768px) { .kt-quick-grid { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: .75rem; } }
        .kt-quick { display: flex; min-width: 0; min-height: 96px; flex-direction: column; align-items: center; justify-content: center; gap: .55rem; padding: .85rem .5rem; border-radius: 1rem; text-align: center; font-size: .8rem; font-weight: 700; color: #f4ecff;
            background: linear-gradient(145deg, rgba(78, 28, 132, .72), rgba(30, 7, 55, .88)); border: 1px solid rgba(196, 167, 255, .34); box-shadow: inset 0 1px 0 rgba(255,255,255,.06); text-decoration: none; transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease; }
        .kt-quick svg { display: block; width: 24px !important; height: 24px !important; flex: none; color: var(--c-primary, #ffc107); }
        .kt-quick:hover { transform: translateY(-2px); border-color: var(--c-primary, #ffc107); box-shadow: 0 0 20px rgba(168, 85, 247, .3), 0 0 14px rgba(245, 179, 1, .12); }
        .kt-quick:focus-visible { outline: 2px solid var(--c-primary, #ffc107); outline-offset: 2px; }
    </style>
</x-app-layout>
