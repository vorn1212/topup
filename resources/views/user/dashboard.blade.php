<x-app-layout>
    @php
        $initials = \Illuminate\Support\Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
    @endphp

    <div class="kt-user-dashboard mx-auto max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8">
        @if (session('error'))
            <div class="kt-alert kt-alert-error mb-4">{{ __(session('error')) }}</div>
        @endif
        @if (session('status'))
            <div class="kt-alert kt-alert-success mb-4">{{ __(session('status')) }}</div>
        @endif
        @unless ($user->isActive())
            <div class="kt-alert kt-alert-warning mb-4">{{ __('Your account is') }} <strong>{{ __($user->status->label()) }}</strong>. {{ __('You can view your history but cannot deposit or place orders. Please contact support.') }}</div>
        @endunless

        <div class="kt-dashboard-layout">
            <main class="kt-dashboard-main">
                <header class="kt-dashboard-heading">
                    <a href="{{ route('home') }}" class="kt-btn-ghost kt-dashboard-back" aria-label="{{ __('Back to home') }}" onclick="if (document.referrer && new URL(document.referrer).origin === location.origin && history.length > 1) { event.preventDefault(); history.back(); }">← {{ __('Back') }}</a>
                    <span class="kt-heading-icon" aria-hidden="true">⌂</span>
                    <div><h1>{{ __('My Dashboard') }}</h1><p>{{ __('Welcome back,') }} {{ $user->name }}!</p></div>
                </header>

                <section class="kt-profile-banner kt-dash-panel" aria-label="{{ __('User Profile') }}">
                    <div class="kt-profile-avatar-wrap">
                        <span class="kt-avatar" aria-label="{{ __('Profile picture') }}">{{ mb_strtoupper($initials) }}</span>
                        <a href="{{ route('profile.edit') }}" class="kt-avatar-edit" aria-label="{{ __('Edit profile') }}">✎</a>
                    </div>
                    <div class="kt-profile-details">
                        <div class="kt-profile-name-line"><h2>{{ $user->name }}</h2><span class="kt-member-badge">{{ __('Member') }}</span></div>
                        <p><span aria-hidden="true">✉</span> {{ $user->email }}</p>
                        <p><span aria-hidden="true">☎</span> {{ $user->phone ?: __('Phone not added') }}</p>
                        <p><span aria-hidden="true">▦</span> {{ __('Member Since') }}: {{ $user->created_at?->translatedFormat('M d, Y') ?? '—' }}</p>
                    </div>
                    <div class="kt-profile-emblem" aria-hidden="true">♛</div>
                    <div class="kt-profile-orbit" aria-hidden="true">✧</div>
                </section>

                <section class="kt-dashboard-stats" aria-label="{{ __('Wallet Overview') }}">
                    <a href="{{ route('wallet.index') }}" class="kt-stat-card kt-stat-balance">
                        <span class="kt-stat-icon" aria-hidden="true">▣</span><span class="kt-stat-copy"><strong>{{ \App\Support\Money::format($stats['balance'], $stats['currency']) }}</strong><small>{{ __('Wallet Balance') }}</small></span>
                        <span class="kt-stat-cta">{{ __('Top Up') }} +</span>
                    </a>
                    <a href="{{ route('orders.index') }}" class="kt-stat-card">
                        <span class="kt-stat-icon" aria-hidden="true">▤</span><span class="kt-stat-copy"><strong>{{ number_format($stats['total_orders']) }}</strong><small>{{ __('Total Orders') }}</small></span>
                    </a>
                    <div class="kt-stat-card">
                        <span class="kt-stat-icon" aria-hidden="true">★</span><span class="kt-stat-copy"><strong>{{ \App\Support\Money::format($stats['total_spending'], $stats['currency']) }}</strong><small>{{ __('Total Spending') }}</small></span>
                    </div>
                    <div class="kt-stat-card">
                        <span class="kt-stat-icon" aria-hidden="true">♔</span><span class="kt-stat-copy"><strong>{{ \App\Support\Money::format($stats['bonus_cashback'], $stats['currency']) }}</strong><small>{{ __('Bonus / Cashback') }}</small></span>
                    </div>
                </section>

                <div class="kt-dashboard-content-grid">
                    <section class="kt-dash-panel kt-orders-panel" aria-labelledby="kt-recent-orders-title">
                        <div class="kt-panel-heading"><h2 id="kt-recent-orders-title">{{ __('Recent Orders') }}</h2><a href="{{ route('orders.index') }}">{{ __('View All') }} →</a></div>
                        <div class="kt-orders-table-wrap">
                            <table class="kt-orders-table">
                                <thead><tr><th>{{ __('Order ID') }}</th><th>{{ __('Game') }}</th><th>{{ __('Product') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                                <tbody>
                                    @forelse ($stats['recent_orders'] as $order)
                                        <tr>
                                            <td><a href="{{ route('orders.show', $order->order_number) }}">#{{ $order->order_number }}</a></td>
                                            <td>{{ $order->game_name }}</td>
                                            <td>{{ $order->product_name }}</td>
                                            <td>{{ \App\Support\Money::format((string) $order->selling_price, $order->currency ?? $stats['currency']) }}</td>
                                            <td><x-status-badge :status="$order->status" /></td>
                                            <td>{{ \Illuminate\Support\Carbon::parse($order->created_at)->translatedFormat('M d, H:i') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="kt-empty-orders">{{ __('No orders yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="kt-dash-panel kt-quick-actions">
                        <h2>{{ __('Quick Actions') }}</h2>
                        <div class="kt-action-grid">
                            <a href="{{ route('orders.index') }}"><span>▤</span>{{ __('My Orders') }}</a>
                            <a href="{{ route('wallet.index') }}"><span>▣</span>{{ __('Wallet') }}</a>
                            <a href="{{ route('wallet.deposit.create') }}"><span>＋</span>{{ __('Deposit / Top Up') }}</a>
                            <a href="{{ route('wallet.index') }}#transactions"><span>⇄</span>{{ __('Transactions') }}</a>
                            <a href="{{ route('home') }}#promotions"><span>🎁</span>{{ __('Promotions') }}</a>
                            <a href="{{ route('profile.edit') }}"><span>⚙</span>{{ __('Profile Settings') }}</a>
                            <a href="{{ route('profile.edit') }}#security"><span>⬟</span>{{ __('Security') }}</a>
                            <a href="{{ route('games.index') }}"><span>🎮</span>{{ __('Top Up Game') }}</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"><span>↪</span>{{ __('Logout') }}</button>
                            </form>
                        </div>
                    </section>
                </div>

                <div class="kt-banner-frame">
                    <a href="{{ route('home') }}#promotions" class="kt-dashboard-promo" aria-label="{{ __('Weekend promotion') }}">
                        <img src="{{ asset('art/we-promo-kh-v6.png') }}" alt="{{ __('Weekend promotion') }}" loading="lazy">
                    </a>
                    @include('site._banner-telegram')
                </div>

                <section class="kt-dash-panel kt-transactions-panel" id="transactions">
                    <div class="kt-panel-heading"><h2>{{ __('Recent wallet transactions') }}</h2><a href="{{ route('wallet.index') }}">{{ __('View All') }} →</a></div>
                    @forelse ($stats['recent_transactions'] as $tx)
                        <div class="kt-transaction-row"><div><strong>{{ $tx->description ? __($tx->description) : __(ucfirst($tx->type)) }}</strong><small>{{ \Illuminate\Support\Carbon::parse($tx->created_at)->translatedFormat('M d, Y H:i') }}</small></div><strong class="{{ $tx->direction === 'credit' ? 'is-credit' : 'is-debit' }}">{{ $tx->direction === 'credit' ? '+' : '−' }}{{ \App\Support\Money::format((string) $tx->amount, $tx->currency ?? $stats['currency']) }}</strong></div>
                    @empty
                        <p class="kt-empty-orders">{{ __('No transactions yet.') }}</p>
                    @endforelse
                </section>
            </main>
        </div>
    </div>

    <style>
        .kt-user-dashboard { color: #f7f1ff; }
        .kt-dashboard-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
        .kt-dashboard-sidebar, .kt-dash-panel, .kt-stat-card { border: 1px solid rgba(177, 92, 255, .55); background: linear-gradient(145deg, rgba(39, 10, 74, .94), rgba(15, 3, 36, .94)); box-shadow: inset 0 1px rgba(255,255,255,.05), 0 0 20px rgba(117, 29, 207, .18); }
        .kt-dashboard-sidebar { position: fixed; z-index: 25; top: 88px; left: max(1rem, calc((100vw - 1440px) / 2 + 32px)); width: var(--kt-sidebar-width); max-height: calc(100vh - 104px); overflow-y: auto; border-radius: 1.25rem; padding: 1rem; }
        .kt-sidebar-title { padding: .35rem .55rem .85rem; color: #c4a4e7; font-size: .75rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .kt-sidebar-nav { display: grid; gap: .35rem; }
        .kt-sidebar-link { display: flex; width: 100%; align-items: center; gap: .8rem; border: 1px solid transparent; border-radius: .8rem; padding: .7rem .75rem; color: #eee3ff; font-weight: 650; text-align: left; text-decoration: none; background: transparent; transition: .18s ease; }
        .kt-sidebar-link:hover { border-color: rgba(192,132,252,.35); background: rgba(132, 45, 212, .22); color: #fff; }
        .kt-sidebar-link.is-active { border-color: rgba(221, 121, 255, .85); background: linear-gradient(100deg, #8e08ee, #5100bb); color: #fff; box-shadow: 0 0 18px rgba(192,38,211,.45); }
        .kt-sidebar-icon { display: grid; width: 1.6rem; flex: 0 0 1.6rem; place-items: center; color: #e9b8ff; font-size: 1.35rem; font-weight: 900; text-shadow: 0 0 10px rgba(216,180,254,.55); }
        .kt-sidebar-logout-form { margin-top: .25rem; }
        .kt-sidebar-logout { cursor: pointer; }
        .kt-sidebar-user { display: flex; align-items: center; gap: .7rem; margin-top: 1rem; border-top: 1px solid rgba(192,132,252,.2); padding: 1rem .25rem .15rem; }
        .kt-sidebar-user small { color: #bda8d3; }
        .kt-avatar { display: grid; width: 104px; height: 104px; flex: 0 0 auto; place-items: center; border: 3px solid #ffca36; border-radius: 50%; background: radial-gradient(circle at 35% 25%, #c64dff, #4a08ae 68%, #17002d); color: #fff; font-size: 2.2rem; font-weight: 900; box-shadow: 0 0 0 5px rgba(206, 87, 255, .18), 0 0 26px rgba(207, 76, 255, .6); }
        .kt-avatar-small { width: 42px; height: 42px; border-width: 2px; font-size: .95rem; }
        .kt-dashboard-main { grid-column: 1; min-width: 0; display: grid; gap: 1.25rem; }
        .kt-dashboard-heading { display: flex; align-items: center; gap: .85rem; }
        .kt-dashboard-back { flex: 0 0 auto; padding: .45rem .7rem; font-size: .8rem; }
        .kt-dashboard-heading h1 { margin: 0; color: #fff; font-size: 1.65rem; font-weight: 850; }
        .kt-dashboard-heading p { margin: .15rem 0 0; color: #d2c1e8; }
        .kt-heading-icon { color: #e8b7ff; font-size: 2.6rem; line-height: 1; text-shadow: 0 0 14px #a855f7; }
        .kt-profile-banner { position: relative; display: flex; min-height: 174px; align-items: center; gap: 1.5rem; overflow: hidden; border-radius: 1.25rem; padding: 1.3rem 1.7rem; background: linear-gradient(90deg, rgba(48, 9, 91, .95), rgba(33, 9, 72, .8)), url('{{ asset('art/we-galaxy-background.png') }}') center 42% / cover; }
        .kt-profile-avatar-wrap { position: relative; z-index: 1; }
        .kt-avatar-edit { position: absolute; right: 0; bottom: 0; display: grid; width: 30px; height: 30px; place-items: center; border: 2px solid #290947; border-radius: 50%; background: #d946ef; color: white; text-decoration: none; }
        .kt-profile-details { position: relative; z-index: 1; display: grid; gap: .38rem; color: #f4eaff; }
        .kt-profile-details p { margin: 0; }
        .kt-profile-details p span { display: inline-block; width: 1.4rem; color: #e5b7ff; }
        .kt-profile-name-line { display: flex; align-items: center; gap: .8rem; margin-bottom: .1rem; }
        .kt-profile-name-line h2 { margin: 0; color: #fff; font-size: 1.35rem; font-weight: 850; }
        .kt-member-badge { border: 1px solid rgba(243, 190, 255, .55); border-radius: 999px; padding: .25rem .7rem; background: linear-gradient(120deg, #b40cf2, #6c1bea); color: #fff; font-size: .75rem; font-weight: 800; }
        .kt-profile-emblem, .kt-profile-orbit { position: absolute; right: 12%; color: rgba(237, 205, 255, .22); font-size: 7rem; }
        .kt-profile-orbit { right: 6%; top: -2rem; color: rgba(196, 132, 252, .15); font-size: 11rem; }
        .kt-dashboard-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .85rem; }
        .kt-stat-card { display: flex; min-width: 0; min-height: 92px; align-items: center; gap: .75rem; border-radius: 1rem; padding: .85rem 1rem; color: #fff; text-decoration: none; }
        .kt-stat-card:hover { border-color: #dc7cff; box-shadow: 0 0 22px rgba(192,38,211,.3); }
        .kt-stat-balance { border-color: rgba(255, 205, 60, .9); box-shadow: 0 0 18px rgba(236, 72, 153, .3), inset 0 0 18px rgba(236,72,153,.1); }
        .kt-stat-icon { flex: 0 0 auto; color: #e6a7ff; font-size: 2.25rem; line-height: 1; text-shadow: 0 0 14px rgba(217,70,239,.8); }
        .kt-stat-balance .kt-stat-icon { color: #ffca36; }
        .kt-stat-copy { display: grid; min-width: 0; gap: .15rem; }
        .kt-stat-copy strong { overflow: hidden; color: #fff; font-size: 1.4rem; font-weight: 850; text-overflow: ellipsis; white-space: nowrap; }
        .kt-stat-copy small { color: #dbc9ee; font-size: .78rem; }
        .kt-stat-cta { margin-left: auto; border-radius: 999px; padding: .45rem .7rem; background: linear-gradient(#ffe579, #ffb900); color: #311300; font-size: .78rem; font-weight: 850; white-space: nowrap; }
        .kt-dashboard-content-grid { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(230px, .8fr); gap: 1rem; align-items: stretch; }
        .kt-dash-panel { min-width: 0; border-radius: 1.2rem; padding: 1.05rem; }
        .kt-panel-heading { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .7rem; }
        .kt-panel-heading h2, .kt-quick-actions h2, .kt-transactions-panel h2 { margin: 0; color: #fff; font-size: 1.15rem; font-weight: 850; }
        .kt-panel-heading a { color: #f08cff; font-weight: 750; text-decoration: none; white-space: nowrap; }
        .kt-orders-table-wrap { overflow-x: auto; }
        .kt-orders-table { width: 100%; border-collapse: collapse; text-align: left; font-size: .82rem; }
        .kt-orders-table th { padding: .65rem .45rem; color: #ceb9e2; font-weight: 650; white-space: nowrap; }
        .kt-orders-table td { border-top: 1px solid rgba(196,132,252,.17); padding: .65rem .45rem; color: #f4eaff; white-space: nowrap; }
        .kt-orders-table td a { color: #fff; font-weight: 750; text-decoration: none; }
        .kt-orders-table td a:hover { color: #ffdb55; }
        .kt-empty-orders { padding: 1.2rem .5rem !important; color: #c4afd7 !important; text-align: center; }
        .kt-action-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .7rem; margin-top: .8rem; }
        .kt-action-grid a, .kt-action-grid button { display: grid; width: 100%; min-height: 76px; align-content: center; justify-items: center; gap: .3rem; border: 1px solid rgba(183,94,255,.56); border-radius: .95rem; background: linear-gradient(145deg, rgba(96,26,166,.7), rgba(31,8,68,.88)); color: #fff; font-size: .78rem; font-weight: 750; text-align: center; text-decoration: none; cursor: pointer; }
        .kt-action-grid a:hover, .kt-action-grid button:hover { border-color: #e879f9; box-shadow: 0 0 18px rgba(192,38,211,.38); }
        .kt-action-grid a span, .kt-action-grid button span { color: #f5bcff; font-size: 1.5rem; line-height: 1; text-shadow: 0 0 12px #c026d3; }
        .kt-action-grid form { min-width: 0; }
        .kt-dashboard-promo { display: block; aspect-ratio: 7 / 2; overflow: hidden; border: 1px solid rgba(213,0,255,.5); border-radius: 1rem; box-shadow: 0 0 20px rgba(128,0,255,.24); }
        .kt-dashboard-promo img { width: 100%; height: 100%; object-fit: fill; }
        .kt-transactions-panel { scroll-margin-top: 1.5rem; }
        .kt-transaction-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; border-top: 1px solid rgba(196,132,252,.18); padding: .8rem .15rem; }
        .kt-transaction-row div { display: grid; gap: .2rem; }
        .kt-transaction-row small { color: #bba7d0; }
        .kt-transaction-row .is-credit { color: #5ee6a8; }.kt-transaction-row .is-debit { color: #fda4af; }
        .kt-alert { border: 1px solid; border-radius: .8rem; padding: .8rem 1rem; }
        .kt-alert-error { border-color: rgba(248,113,113,.5); background: rgba(127,29,29,.35); color: #fecaca; }
        .kt-alert-success { border-color: rgba(74,222,128,.45); background: rgba(20,83,45,.35); color: #bbf7d0; }
        .kt-alert-warning { border-color: rgba(250,204,21,.45); background: rgba(113,63,18,.35); color: #fef08a; }
        @media (max-width: 1050px) { .kt-dashboard-layout { --kt-sidebar-width: 210px; gap: 1rem; } .kt-dashboard-sidebar { width: 210px; } .kt-dashboard-stats { grid-template-columns: repeat(2,minmax(0,1fr)); } .kt-dashboard-content-grid { grid-template-columns: 1fr; } }
        @media (max-width: 700px) { .kt-dashboard-layout { grid-template-columns: 1fr; } .kt-dashboard-sidebar { position: static; z-index: auto; width: auto; max-height: none; overflow: visible; margin: .6rem .75rem; padding: .55rem; } .kt-dashboard-main { grid-column: 1; gap: .9rem; } .kt-sidebar-title, .kt-sidebar-user { display: none; } .kt-sidebar-nav { grid-template-columns: repeat(4,minmax(0,1fr)); gap: .3rem; } .kt-sidebar-link { min-height: 58px; flex-direction: column; justify-content: center; gap: .15rem; padding: .35rem .15rem; font-size: .65rem; line-height: 1.1; text-align: center; } .kt-sidebar-icon { width: 1.2rem; flex-basis: auto; font-size: 1.05rem; } .kt-sidebar-logout-form { margin: 0; } .kt-dashboard-heading h1 { font-size: 1.3rem; } .kt-profile-banner { min-height: 0; gap: .9rem; padding: 1rem; } .kt-avatar { width: 72px; height: 72px; font-size: 1.6rem; } .kt-profile-name-line { flex-wrap: wrap; gap: .35rem; } .kt-profile-name-line h2 { font-size: 1.1rem; } .kt-profile-details { font-size: .79rem; } .kt-profile-details p { overflow-wrap: anywhere; } .kt-profile-emblem, .kt-profile-orbit { display: none; } .kt-stat-card { min-height: 76px; gap: .5rem; padding: .65rem; } .kt-stat-icon { font-size: 1.7rem; } .kt-stat-copy strong { font-size: 1.05rem; } .kt-stat-copy small { font-size: .68rem; } .kt-stat-cta { display: none; } .kt-dash-panel { padding: .8rem; } .kt-orders-table { min-width: 680px; } .kt-dashboard-promo { aspect-ratio: 8 / 3; } }
        @media (prefers-reduced-motion: reduce) { .kt-stat-card, .kt-action-grid a, .kt-action-grid button { transition: none; } }
        @media (max-width: 420px) { .kt-sidebar-nav { grid-template-columns: repeat(3,minmax(0,1fr)); } }
    </style>
</x-app-layout>
