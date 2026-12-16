@php
    $priceMap = $products->mapWithKeys(fn ($p) => [
        'p'.$p->id => \App\Support\Money::display((string) $p->selling_price, $p->currency),
    ])->all() + $luckyBoxes->mapWithKeys(fn ($b) => [
        'pL'.$b->id => \App\Support\Money::display((string) $b->price),
    ])->all();

    // The exact price the customer is looking at; the server compares it with the real price.
    $rawMap = $products->mapWithKeys(fn ($p) => [
        'p'.$p->id => \App\Support\Money::normalize((string) $p->selling_price),
    ])->all() + $luckyBoxes->mapWithKeys(fn ($b) => [
        'pL'.$b->id => \App\Support\Money::normalize((string) $b->price),
    ])->all();

    $canOrder = $orderingReady && (! $user || $user->isActive());
    $showWallet = $orderingReady && $user && $user->isActive();

    $input = 'mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

    // Every sentence the page scripts can show, translated on the server.
    $t = [
        'notFound' => __('We could not find this player account.'),
        'payConfirm' => $showWallet ? __('Pay :price from your wallet?') : __('Pay :price by QR code?'),
        'checking' => __('Checking player…'),
        'tooMany' => __('Too many checks. Please wait a few seconds…'),
        'couldNotVerify' => __('Could not verify the player right now. You can still continue.'),
        'adminDetails' => __('Admin details'),
        'checkOff' => __('Player check is off.'),
        'invalid' => __('✗ Player not found. Please check your ID.'),
        'gameId' => __('Game ID'),
        'userName' => __('User Name'),
        'status' => __('Status'),
        'found' => __('✓ Player found'),
        'region' => __('Region'),
        'promoPackage' => __('This promo code does not work with this package.'),
        'promoError' => __('Could not check the code. Please try again.'),
        'promoWait' => __('Too many tries. Please wait a minute and try again.'),
    ];
@endphp

<x-public-layout :title="__('Buy :game top-up online', ['game' => $game->name])"
                 :description="__('Choose your :game package, enter your player details and pay by QR code.', ['game' => $game->name])"
                 :image="$game->seoImage()">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        <nav class="mb-4 text-xs text-gray-500">
            <a href="{{ route('games.index') }}" class="hover:underline">{{ __('Games') }}</a> /
            <a href="{{ route('games.show', $game->slug) }}" class="hover:underline">{{ $game->name }}</a> / {{ __('Top up') }}
        </nav>


        <div class="mb-4 space-y-3">
            <x-flash />
            @if (session('insufficient'))
                <div class="rounded-md bg-yellow-50 p-4 text-sm text-yellow-800">
                    {{ __('Please') }} <a href="{{ route('wallet.deposit.create') }}" class="font-semibold underline">{{ __('deposit money') }}</a> {{ __('to your wallet, then place the order again.') }}
                </div>
            @endif
        </div>

        <form id="topup-form" method="POST" action="{{ $orderingReady ? ($showWallet ? route('orders.store') : route('checkout.store')) : '#' }}"
              class="kt-topup-grid"
              x-data="{ selected: @js($selectedId), prices: @js($priceMap), raw: @js($rawMap), t: @js($t), submitting: false, ...ktPromo(@js(route('games.promo-code', $game->slug)), @js(is_string(old('promo_code')) ? old('promo_code') : '')) }"
              x-init="if (promoInput) applyPromo()"
              x-on:change="if (promo && $event.target.name && $event.target.name.startsWith('fields[')) applyPromo()"
              x-on:submit="if (promoInput.trim() && ! promo) { $event.preventDefault(); applyPromo() } else if (submitting || ! confirm((window.playerCheck && window.playerCheck.state === 'invalid' ? t.notFound + ' ' : '') + t.payConfirm.replace(':price', selected ? finalPrice() : ''))) { $event.preventDefault() } else { submitting = true }">
            @csrf
            <input type="hidden" name="game" value="{{ $game->slug }}" />
            <input type="hidden" name="request_token" value="{{ $requestToken }}" />
            <input type="hidden" name="expected_price" x-bind:value="selected ? (quote() ? quote().raw : raw['p' + selected]) : ''" />
            <input type="hidden" name="promo_code" x-bind:value="quote() ? promo.code : ''" />

            {{-- Game identification --}}
            <aside class="kt-side kt-area-side lg:sticky lg:top-20">
                <div class="kt-side-game">
                    @if ($game->catalogImageUrl())
                        <img src="{{ $game->catalogImageUrl() }}" alt="" class="kt-side-logo">
                    @else
                        <span class="kt-side-logo kt-side-initial">{{ mb_substr($game->name, 0, 1) }}</span>
                    @endif
                    <h1 class="kt-side-title">{{ __('Top up :game', ['game' => $game->name]) }}</h1>
                </div>
            </aside>

                {{-- Step 1: player information --}}
                <div class="kt-area-player rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h2 class="kt-step mb-4"><span class="kt-step-no">1</span> {{ __('Player information') }}</h2>

                    @forelse ($fields as $field)
                        @php
                            $name = $field->provider_field_name;
                            $isServer = in_array($name, ['server_id', 'zone_id'], true);
                            $isPlayer = in_array($name, ['player_id', 'user_id', 'uid'], true);
                            $placeholder = $isPlayer ? __('Enter your game user ID') : ($isServer ? __('Enter your server ID') : __('Enter your :field', ['field' => __($field->label)]));
                            $hint = $isPlayer ? __('Enter your in-game user ID') : ($isServer ? __('Enter your game server ID') : null);
                        @endphp
                        <div class="mb-4">
                            <label class="kt-field-label" for="field_{{ $name }}">
                                @if ($isServer)
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/></svg>
                                @else
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="4.5"/><path d="M3.5 21c.8-4.4 4.3-7 8.5-7s7.7 2.6 8.5 7z"/></svg>
                                @endif
                                {{ __($field->label) }}
                                @if ($field->required)<span class="text-red-500">*</span>@endif
                            </label>

                            @if ($field->type === 'select')
                                <select id="field_{{ $name }}" name="fields[{{ $name }}]" @required($field->required) class="{{ $input }}">
                                    <option value="">{{ __('Choose…') }}</option>
                                    @foreach ($field->options ?? [] as $option)
                                        <option value="{{ $option }}" @selected(old('fields.'.$name) === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="field_{{ $name }}" name="fields[{{ $name }}]" type="text" autocomplete="off"
                                       inputmode="{{ $field->type === 'number' ? 'numeric' : 'text' }}"
                                       value="{{ old('fields.'.$name) }}" placeholder="{{ $placeholder }}" @required($field->required) class="{{ $input }}" />
                            @endif

                            @if ($hint)
                                <p class="kt-field-hint">{{ $hint }}</p>
                            @endif
                            <x-input-error :messages="$errors->get('fields.'.$name)" class="mt-1" />
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('No player information is needed for this game.') }}</p>
                    @endforelse

                    {{-- Automatic player check: the result card appears right under the text boxes --}}
                    @if ($validationReady)
                        <div id="player-check" data-enabled="1">
                            <div id="player-result" class="hidden" role="status" aria-live="polite"></div>
                            <button type="button" id="player-retry" class="mt-1 hidden text-xs text-indigo-600 hover:underline">{{ __('Try again') }}</button>
                        </div>
                    @endif

                    @if ($fields->isNotEmpty())
                        <p class="kt-field-note">
                            <strong>{{ __('Note:') }}</strong>
                            <span class="kt-field-note-copy">{{ $fields->contains(fn ($f) => in_array($f->provider_field_name, ['server_id', 'zone_id'], true))
                                ? __('Make sure your User ID and Server ID are correct. Incorrect information may result in failed delivery.')
                                : __('Make sure your User ID is correct. Incorrect information may result in failed delivery.') }}</span>
                        </p>
                    @endif
                </div>

                {{-- Step 3: package --}}
                <div class="kt-area-packs rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <h2 class="kt-step mb-4"><span class="kt-step-no">3</span> {{ __('Choose a package') }}</h2>

                    @if ($luckyBoxes->isNotEmpty())
                        {{-- Lucky boxes: one price, the package is drawn at random after payment. --}}
                        <h3 class="kt-pkg-group">🎁 {{ __('Lucky boxes') }}</h3>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($luckyBoxes as $box)
                                <label class="kt-pack kt-lucky cursor-pointer" :class="selected == 'L{{ $box->id }}' ? 'is-selected' : ''">
                                    <input type="radio" name="lucky_box_id" value="{{ $box->id }}" x-on:change="selected = 'L{{ $box->id }}'"
                                           x-bind:checked="selected == 'L{{ $box->id }}'" @checked($selectedId === 'L'.$box->id) class="sr-only">
                                    <span class="kt-lucky-icon" aria-hidden="true">🎁</span>
                                    <span class="kt-pack-name">{{ $box->name }}</span>
                                    @if ($box->description)
                                        <span class="kt-lucky-text">{{ $box->description }}</span>
                                    @endif
                                    <span class="kt-pack-price">{{ \App\Support\Money::display((string) $box->price) }}</span>
                                </label>
                            @endforeach
                        </div>
                        @foreach ($luckyBoxes as $box)
                            <div class="kt-lucky-odds" x-show="selected == 'L{{ $box->id }}'" style="display: none">
                                <p class="kt-lucky-odds-title">{{ __('You get one of these packages, picked at random after payment:') }}</p>
                                <ul>
                                    @foreach ($box->chances() as $chance)
                                        <li><span>{{ $chance['prize']->product->name }}</span><strong>{{ $chance['percent'] }}%</strong></li>
                                    @endforeach
                                </ul>
                                <p class="kt-lucky-odds-note">{{ __('Promo codes do not work with lucky boxes.') }}</p>
                            </div>
                        @endforeach
                    @endif

                    @forelse ($packageGroups as $group)
                    @if ($group['label'])
                        <h3 class="kt-pkg-group">{{ __($group['label']) }}</h3>
                    @endif
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($group['products'] as $product)
                            <label class="kt-pack {{ $product->is_available ? 'cursor-pointer' : 'cursor-not-allowed opacity-50' }}"
                                   :class="selected == {{ $product->id }} ? 'is-selected' : ''">
                                <input type="radio" name="product_id" value="{{ $product->id }}" x-model="selected" x-bind:required="! String(selected || '').startsWith('L')"
                                       @checked($selectedId === $product->id) @disabled(! $product->is_available) class="sr-only">
                                <x-package-icon :url="$product->iconUrl($game)" class="h-10 w-10 shrink-0" />
                                <span class="kt-pack-name">{{ $product->name }}</span>
                                <span class="kt-pack-price">
                                    {{ $product->is_available ? \App\Support\Money::display((string) $product->selling_price, $product->currency) : __('Unavailable') }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('Packages are coming soon.') }}</p>
                    @endforelse
                    <x-input-error :messages="$errors->get('product_id')" class="mt-2" />
                </div>

            {{-- Step 2: summary and payment (under the player information; its own column on wide screens) --}}
            <div class="kt-area-pay rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 xl:sticky xl:top-20">
                <h2 class="kt-step mb-4"><span class="kt-step-no">2</span> {{ __('Payment') }}</h2>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">{{ __('Price') }}</span>
                    <span class="text-2xl font-extrabold text-indigo-600" x-text="selected ? finalPrice() : '—'"></span>
                </div>
                <div class="mt-1 flex items-center justify-between text-sm" x-show="quote()" style="display: none">
                    <span class="text-gray-600">{{ __('Discount') }}</span>
                    <span><s class="text-gray-500" x-text="prices['p' + selected]"></s> <strong class="kt-promo-ok" x-text="quote() ? '−' + quote().discount : ''"></strong></span>
                </div>

                <div class="kt-promo">
                    <label for="promo_input" class="text-sm text-gray-600">{{ __('Promo code') }}</label>
                    <div class="kt-promo-row">
                        <input id="promo_input" type="text" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false"
                               placeholder="{{ __('Enter code') }}" class="rounded-md border-gray-300 text-sm shadow-sm"
                               x-model="promoInput" x-bind:readonly="!! promo" x-on:input="promoError = ''" x-on:keydown.enter.prevent="promo || applyPromo()" />
                        <button type="button" class="kt-btn-ghost" x-show="! promo" x-bind:disabled="promoBusy || ! promoInput.trim()" x-on:click="applyPromo()">{{ __('Apply') }}</button>
                        <button type="button" class="kt-btn-ghost" x-show="promo" style="display: none" x-on:click="promo = null; promoInput = ''">{{ __('Remove') }}</button>
                    </div>
                    <p class="kt-promo-note kt-promo-bad" role="alert" x-show="promoError" x-text="promoError" style="display: none"></p>
                    <p class="kt-promo-note kt-promo-ok" x-show="promo && (quote() || ! selected)" style="display: none">✓ {{ __('Promo code applied') }}</p>
                    <p class="kt-promo-note kt-promo-bad" x-show="promo && selected && ! quote()" x-text="t.promoPackage" style="display: none"></p>
                </div>

                @if ($user)
                    <div class="mt-2 flex items-center justify-between text-sm">
                        <span class="text-gray-600">{{ __('Your wallet balance') }}</span>
                        <span class="font-medium text-gray-900">{{ \App\Support\Money::format($balance) }}</span>
                    </div>
                    <p class="mt-1 text-right text-xs">
                        <a href="{{ route('wallet.deposit.create') }}" class="text-indigo-600 hover:underline">{{ __('Deposit money') }}</a>
                    </p>
                @endif

                <p class="mt-3 text-xs text-gray-500">{{ __('The final price is confirmed again when you place the order.') }}</p>

                @if ($user && ! $user->isActive())
                    <div class="mt-4 rounded-md bg-yellow-50 p-3 text-sm text-yellow-800">
                        {{ __('Your account is :status. You cannot place orders. Please contact support.', ['status' => __($user->status->label())]) }}
                    </div>
                @endif

                @if ($user && $user->isActive() && ! $orderingReady)
                    <div class="mt-4 rounded-md bg-blue-50 p-3 text-sm text-blue-800">{{ __('Ordering opens soon.') }}</div>
                @endif

                <button type="submit" x-bind:disabled="{{ $canOrder ? 'submitting' : 'true' }}" class="kt-btn-gold mt-4 w-full !py-3 text-base">
                    {{ $showWallet ? __('Pay with wallet') : __('Pay with QR') }}
                </button>
            </div>
        </form>
    </div>

    <script>
        // Promo code box. The answer holds the new price of every package, so switching packages asks nothing
        // again. The server works out the real price once more when the order is placed.
        function ktPromo(url, input) {
            return {
                promoInput: input, promo: null, promoError: '', promoBusy: false,
                quote() { return (this.promo && this.selected && this.promo.prices['p' + this.selected]) || null; },
                finalPrice() { var q = this.quote(); return q ? q.price : this.prices['p' + this.selected]; },
                applyPromo() {
                    var self = this;
                    if (self.promoBusy || ! self.promoInput.trim()) return;
                    self.promoBusy = true;
                    self.promoError = '';
                    // The in-game ID decides whether the code may still be used.
                    var fields = {};
                    document.querySelectorAll('#topup-form [name^="fields["]').forEach(function (el) {
                        if (el.value.trim()) fields[el.name.slice(7, -1)] = el.value.trim();
                    });
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json', 'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ code: self.promoInput.trim(), fields: fields }),
                        credentials: 'same-origin'
                    }).then(function (r) {
                        return r.json().then(function (json) {
                            if (r.ok) { self.promo = json; self.promoInput = json.code; }
                            else { self.promo = null; self.promoError = r.status === 422 ? json.message : (r.status === 429 ? self.t.promoWait : self.t.promoError); }
                        });
                    }).catch(function () { self.promo = null; self.promoError = self.t.promoError; })
                        .finally(function () { self.promoBusy = false; });
                }
            };
        }
    </script>

    <style>
        .kt-promo { margin-top: .9rem; }
        .kt-promo-row { display: flex; gap: .5rem; margin-top: .3rem; }
        .kt-promo-row input { flex: 1; min-width: 0; text-transform: uppercase; }
        .kt-promo-row input::placeholder { text-transform: none; }
        .kt-promo-row button { padding: .4rem .9rem; font-size: .85rem; cursor: pointer; }
        .kt-promo-row button:disabled { opacity: .5; cursor: default; }
        .kt-promo-note { margin-top: .35rem; font-size: .8rem; }
        .kt-promo-ok { color: #4ade80; }
        .kt-promo-bad { color: #fca5a5; }
        /* Step order: game, 1 player information, 2 payment, 3 package. On wide screens payment gets its own right column. */
        .kt-topup-grid { display: grid; gap: 1.25rem; grid-template-columns: minmax(0, 1fr); grid-template-areas: "side" "player" "pay" "packs"; }
        .kt-area-side { grid-area: side; }
        .kt-area-player { grid-area: player; }
        .kt-area-pay { grid-area: pay; }
        .kt-area-packs { grid-area: packs; }
        @media (min-width: 1024px) {
            .kt-topup-grid { align-items: start; grid-template-columns: 230px minmax(0, 1fr); grid-template-areas: "side player" "side pay" "side packs"; }
        }
        @media (min-width: 1280px) {
            .kt-topup-grid { grid-template-columns: 230px minmax(0, 1fr) 300px; grid-template-rows: auto 1fr; grid-template-areas: "side player pay" "side packs pay"; }
        }
        .kt-side { padding: 1rem; border-radius: 1.25rem; background: rgba(36, 16, 79, .72); border: 1px solid rgba(196, 167, 255, .3); }
        .kt-side-game { display: flex; align-items: center; gap: .8rem; }
        @media (min-width: 1024px) { .kt-side-game { flex-direction: column; text-align: center; } }
        .kt-side-logo { width: 64px; height: 64px; flex: none; border-radius: 1.1rem; object-fit: cover; border: 2px solid rgba(255, 213, 74, .6); box-shadow: 0 0 20px rgba(192, 38, 211, .5); }
        @media (min-width: 1024px) { .kt-side-logo { width: 96px; height: 96px; } }
        .kt-side-initial { display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 900; color: #ffd54a; background: #3b1a7a; }
        .kt-side-title { font-size: 1.15rem; font-weight: 800; line-height: 1.25; color: #f4ecff; }
        .kt-field-label { display: flex; align-items: center; gap: .4rem; margin-bottom: .35rem; font-size: .9rem; font-weight: 700; color: #f4ecff; }
        .kt-field-label svg { color: var(--kt-gold, #ffc107); }
        .kt-field-hint { margin-top: .3rem; font-size: .75rem; color: rgba(221, 214, 254, .65); }
        .kt-field-note { position: relative; isolation: isolate; overflow: hidden; margin-top: .7rem; padding: .75rem .9rem; border-radius: .85rem; font-size: .8rem; line-height: 1.45; color: #e9d5ff; background: linear-gradient(115deg, rgba(49, 14, 87, .96), rgba(25, 5, 46, .98)); border: 1px solid rgba(192, 132, 252, .52); box-shadow: 0 0 16px rgba(147, 51, 234, .15); animation: kt-player-magic-glow 4.2s ease-in-out infinite; }
        .kt-field-note::before { position: absolute; inset: 0; content: ''; pointer-events: none; background: linear-gradient(110deg, transparent 15%, rgba(232, 121, 249, .1) 48%, transparent 78%); transform: translateX(-100%); animation: kt-note-shimmer 5s ease-in-out infinite; }
        .kt-field-note::after, .kt-player-result-card::after { position: absolute; z-index: 0; inset: 0; content: ''; pointer-events: none; background-image: radial-gradient(circle at 8% 24%, rgba(255,255,255,.85) 0 1px, transparent 1.7px), radial-gradient(circle at 24% 78%, rgba(216,180,254,.9) 0 1px, transparent 1.8px), radial-gradient(circle at 53% 20%, rgba(255,255,255,.7) 0 1px, transparent 1.7px), radial-gradient(circle at 74% 68%, rgba(192,132,252,.9) 0 1.2px, transparent 2px), radial-gradient(circle at 93% 33%, rgba(255,255,255,.8) 0 1px, transparent 1.7px); background-size: 100% 100%; opacity: .32; animation: kt-galaxy-twinkle 5s ease-in-out infinite alternate; }
        .kt-field-note > *, .kt-player-result-card > * { position: relative; z-index: 1; }
        .kt-field-note strong { color: #f0abfc; }
        .kt-field-note-copy { display: inline; }
        .kt-player-result-card { position: relative; isolation: isolate; overflow: hidden; border: 1px solid rgba(192, 132, 252, .65); background: linear-gradient(125deg, rgba(58, 20, 104, .98), rgba(27, 7, 52, .98) 72%); box-shadow: 0 0 18px rgba(147, 51, 234, .22), inset 0 1px rgba(255, 255, 255, .06); animation: kt-player-magic-glow 3.6s ease-in-out infinite; }
        .kt-player-result-card::before { position: absolute; z-index: 0; inset: -50%; content: ''; background: radial-gradient(ellipse at 20% 30%, rgba(216, 180, 254, .22), transparent 46%), radial-gradient(ellipse at 85% 100%, rgba(168, 85, 247, .28), transparent 48%), radial-gradient(ellipse at 55% 55%, rgba(88, 28, 135, .2), transparent 55%); animation: kt-player-magic-drift 8s ease-in-out infinite alternate; }
        .kt-player-result-icon { background: linear-gradient(145deg, rgba(168, 85, 247, .34), rgba(91, 33, 182, .46)); color: #e9d5ff; border: 1px solid rgba(216, 180, 254, .38); box-shadow: 0 0 14px rgba(192, 132, 252, .16); }
        .kt-player-result-card .kt-result-id { color: #f5d0fe; }
        .kt-player-result-card .kt-result-name { color: #fde68a; }
        @keyframes kt-note-shimmer { 0%, 72%, 100% { transform: translateX(-100%); } 88% { transform: translateX(100%); } }
        @keyframes kt-galaxy-twinkle { from { opacity: .18; transform: translate3d(-1%, 0, 0); } to { opacity: .52; transform: translate3d(1%, -1%, 0); } }
        @keyframes kt-player-magic-glow { 0%, 100% { box-shadow: 0 0 16px rgba(147, 51, 234, .18), inset 0 1px rgba(255, 255, 255, .06); } 50% { box-shadow: 0 0 24px rgba(192, 132, 252, .34), inset 0 1px rgba(255, 255, 255, .1); } }
        @keyframes kt-player-magic-drift { from { transform: translate3d(-2%, -1%, 0) rotate(-3deg); } to { transform: translate3d(2%, 1%, 0) rotate(3deg); } }
        @media (prefers-reduced-motion: reduce) { .kt-field-note, .kt-field-note::before, .kt-field-note::after, .kt-player-result-card, .kt-player-result-card::before, .kt-player-result-card::after { animation: none !important; } }
        .kt-pkg-group { margin: 1.5rem 0 .65rem; font-size: .95rem; font-weight: 700; color: #f4ecff; }
        .kt-step + .kt-pkg-group { margin-top: 0; }
        .kt-step { display: flex; align-items: center; gap: .6rem; font-weight: 800; color: #f4ecff; }
        .kt-step-no { width: 1.8rem; height: 1.8rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 9999px; font-size: .85rem; font-weight: 900;
            color: var(--c-primary-ink, #1a0a00); background: linear-gradient(180deg, color-mix(in srgb, var(--c-primary, #f5b301) 65%, #fff), var(--c-primary, #f5b301)); }
        .kt-pack { position: relative; display: flex; flex-direction: column; align-items: center; gap: .35rem; padding: .9rem .6rem; text-align: center; border-radius: 1rem;
            background: rgba(52, 24, 110, .55); border: 1px solid rgba(196, 167, 255, .3); transition: border-color .15s, box-shadow .15s, transform .15s; }
        .kt-pack:hover { border-color: rgba(255, 213, 74, .6); }
        .kt-pack.is-selected { border-color: var(--c-primary, #f5b301); background: rgba(245, 179, 1, .12); box-shadow: 0 0 22px rgba(245, 179, 1, .3); }
        .kt-pack.is-selected::after { content: "✓"; position: absolute; top: .4rem; right: .5rem; width: 1.2rem; height: 1.2rem; display: flex; align-items: center; justify-content: center;
            border-radius: 9999px; font-size: .7rem; font-weight: 900; color: #1a0a00; background: var(--c-primary, #f5b301); }
        .kt-pack:has(input:focus-visible) { outline: 2px solid var(--c-primary, #f5b301); outline-offset: 2px; }
        .kt-pack-name { font-size: .85rem; font-weight: 700; color: #f4ecff; line-height: 1.2; word-break: break-word; }
        .kt-pack-price { font-size: .95rem; font-weight: 800; color: #ffd54a; }
        .kt-lucky { background: linear-gradient(145deg, rgba(120, 40, 160, .6), rgba(52, 24, 110, .6)); border-color: rgba(255, 213, 74, .45); }
        .kt-lucky-icon { font-size: 2rem; line-height: 1; }
        .kt-lucky-text { font-size: .72rem; color: rgba(233, 213, 255, .8); line-height: 1.3; }
        .kt-lucky-odds { margin-top: .8rem; padding: .8rem .9rem; border-radius: .85rem; background: rgba(36, 16, 79, .72); border: 1px solid rgba(196, 167, 255, .3); font-size: .85rem; color: #f4ecff; }
        .kt-lucky-odds-title { margin-bottom: .45rem; font-weight: 700; }
        .kt-lucky-odds li { display: flex; justify-content: space-between; gap: .75rem; padding: .25rem 0; border-top: 1px solid rgba(196, 167, 255, .15); }
        .kt-lucky-odds li strong { color: #ffd54a; }
        .kt-lucky-odds-note { margin-top: .45rem; font-size: .75rem; color: rgba(221, 214, 254, .65); }
    </style>

    @if ($validationReady)
        <script>
            (function () {
                var holder = document.getElementById('player-check');
                if (!holder || holder.dataset.enabled !== '1') return; // guests: no automatic check

                var form = document.getElementById('topup-form');
                var result = document.getElementById('player-result');
                var retry = document.getElementById('player-retry');
                var token = document.querySelector('meta[name="csrf-token"]').content;
                var url = @js($validateUrl);
                var t = @js($t);

                var cache = {};
                var timer = null;
                var controller = null;
                var sequence = 0;
                var lastKey = null;

                // Read by the pay button: it warns when the account was not found.
                window.playerCheck = { state: 'idle' };

                var styles = {
                    bad: 'mt-2 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200',
                    wait: 'mt-2 text-sm text-gray-500',
                    warn: 'mt-2 text-sm text-yellow-700'
                };

                var userIcon = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">'
                    + '<path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM16 11l2 2 4-4"/></svg>';

                // A plain text line (waiting, not found, warnings).
                function show(kind, text) {
                    result.textContent = text; // plain text only
                    result.className = styles[kind];
                }

                // One "Label : value" row. The value is set as text, so a player name can never inject HTML.
                function row(label, value, valueClass) {
                    var line = document.createElement('div');
                    line.className = 'flex flex-wrap gap-x-2 text-sm';

                    var name = document.createElement('span');
                    name.className = 'w-20 flex-none text-gray-500';
                    name.textContent = label + ' :';

                    var text = document.createElement('span');
                    text.className = valueClass;
                    text.textContent = value;

                    line.appendChild(name);
                    line.appendChild(text);

                    return line;
                }

                // The green result card: Game ID (with the server in brackets) and the user name.
                function showCard(out) {
                    result.textContent = '';
                    result.className = 'kt-player-result-card mt-3 flex items-center gap-4 rounded-xl p-4';

                    var icon = document.createElement('div');
                    icon.className = 'kt-player-result-icon flex h-12 w-12 flex-none items-center justify-center rounded-full';
                    icon.innerHTML = userIcon; // our own constant markup, never user data

                    var lines = document.createElement('div');
                    lines.className = 'min-w-0 space-y-1';
                    lines.appendChild(row(t.gameId, out.gameId, 'kt-result-id break-all font-semibold'));

                    if (out.name) {
                        lines.appendChild(row(t.userName, out.name, 'kt-result-name break-all font-bold'));
                    } else {
                        lines.appendChild(row(t.status, t.found, 'kt-result-name font-semibold'));
                    }

                    if (out.region) {
                        lines.appendChild(row(t.region, out.region, 'kt-result-id'));
                    }

                    result.appendChild(icon);
                    result.appendChild(lines);
                }

                function hide() {
                    result.textContent = '';
                    result.className = 'hidden';
                    retry.classList.add('hidden');
                    window.playerCheck.state = 'idle';
                }

                function inputs() {
                    return Array.prototype.slice.call(form.querySelectorAll('[name^="fields["]'));
                }

                // The values to check, or null while a required box is still empty.
                function collect() {
                    var values = {};
                    var list = inputs();

                    for (var i = 0; i < list.length; i++) {
                        var value = list[i].value.trim();
                        if (list[i].required && value === '') return null;
                        if (value !== '') values[list[i].name] = value;
                    }

                    return Object.keys(values).length ? values : null;
                }

                // "292315248 (9531)": the first field, then the others in brackets.
                function gameId(values) {
                    var keys = Object.keys(values);
                    var rest = keys.slice(1).map(function (key) { return values[key]; });

                    return values[keys[0]] + (rest.length ? ' (' + rest.join(', ') + ')' : '');
                }

                function render(out) {
                    if (out.kind === 'card') {
                        showCard(out);
                    } else {
                        show(out.kind, out.text);
                    }

                    window.playerCheck.state = out.state;
                    retry.classList.add('hidden');
                }

                // "detail" is only sent by the server to staff (admins), never to customers.
                function failed(detail) {
                    lastKey = null;
                    show('warn', t.couldNotVerify + (detail ? ' [' + t.adminDetails + ': ' + detail + ']' : ''));
                    window.playerCheck.state = 'error';
                    retry.classList.remove('hidden');
                }

                function handle(response, key, values) {
                    if (response.status === 422) { lastKey = null; hide(); return; } // incomplete ID: stay quiet

                    if (response.status === 429) {
                        lastKey = null;
                        show('wait', t.tooMany);
                        window.playerCheck.state = 'error';
                        retry.classList.remove('hidden');
                        return;
                    }

                    if (!response.ok || !response.json.data) {
                        failed(response.json && response.json.errors ? response.json.errors.detail : null);
                        return;
                    }

                    var data = response.json.data;

                    if (data.supported === false) {
                        if (data.detail) {
                            show('warn', t.checkOff + ' [' + t.adminDetails + ': ' + data.detail + ']');
                            window.playerCheck.state = 'idle';
                        } else {
                            hide();
                        }
                        return;
                    }

                    var out = data.valid
                        ? { kind: 'card', state: 'valid', gameId: gameId(values), name: data.player_name || null, region: data.region || null }
                        : { kind: 'bad', state: 'invalid', text: t.invalid };

                    cache[key] = out;
                    render(out);
                }

                function run() {
                    var values = collect();

                    if (!values) { lastKey = null; hide(); return; }

                    var key = JSON.stringify(values);
                    if (key === lastKey) return;
                    lastKey = key;

                    if (cache[key]) { render(cache[key]); return; }

                    if (controller) controller.abort();
                    controller = new AbortController();
                    var mine = ++sequence;

                    show('wait', t.checking);
                    window.playerCheck.state = 'checking';
                    retry.classList.add('hidden');

                    var body = new FormData();
                    Object.keys(values).forEach(function (name) { body.append(name, values[name]); });

                    fetch(url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                        body: body,
                        credentials: 'same-origin',
                        signal: controller.signal
                    })
                        .then(function (r) {
                            return r.json().catch(function () { return {}; }).then(function (json) {
                                return { status: r.status, ok: r.ok, json: json };
                            });
                        })
                        .then(function (response) {
                            if (mine !== sequence) return; // an older answer: ignore it
                            handle(response, key, values);
                        })
                        .catch(function (error) {
                            if (error && error.name === 'AbortError') return;
                            if (mine !== sequence) return;
                            failed(null);
                        });
                }

                inputs().forEach(function (el) {
                    el.addEventListener('input', function () {
                        // The old answer belongs to the old text: remove it immediately.
                        lastKey = null;
                        if (controller) controller.abort();
                        sequence++;
                        hide();
                        clearTimeout(timer);
                        timer = setTimeout(run, 800);
                    });

                    el.addEventListener('change', function () {
                        clearTimeout(timer);
                        run();
                    });
                });

                retry.addEventListener('click', function () { lastKey = null; run(); });

                run(); // checks the values that are already there (for example after a failed order)
            })();
        </script>
    @endif
</x-public-layout>
