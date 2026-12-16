@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm';
    $label = 'block text-sm font-medium text-gray-700';
    $money = fn ($value) => $value === null ? '' : \App\Support\Money::round((string) $value, 2);

    // Starting values for the live chance and profit table.
    $startWeights = $products->mapWithKeys(fn ($p) => [
        'p'.$p->id => (int) old('weights.'.$p->id, $weights[$p->id] ?? 0),
    ])->all();
    $costs = $products->mapWithKeys(fn ($p) => ['p'.$p->id => (float) $p->provider_cost])->all();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $box ? __('Lucky box: :name', ['name' => $box->name]) : __('New lucky box') }}
        </h2>
    </x-slot>

    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            @if (! $game)
                {{-- Step 1: the game. Its packages become the prizes. --}}
                <form method="GET" action="{{ route('admin.lucky-boxes.create') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                    <div>
                        <label class="{{ $label }}" for="game">{{ __('Game') }}</label>
                        <select id="game" name="game" required class="{{ $input }}">
                            <option value="">{{ __('Choose a game') }}</option>
                            @foreach ($games as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">{{ __('The prizes are packages of this game.') }}</p>
                    </div>
                    <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('Next') }}</button>
                </form>
            @else
                <form method="POST" action="{{ $box ? route('admin.lucky-boxes.update', $box) : route('admin.lucky-boxes.store') }}"
                      class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5"
                      x-data="ktLuckyForm(@js($startWeights), @js($costs), @js((string) old('price', $money($box?->price))))">
                    @csrf
                    @if ($box) @method('PATCH') @else <input type="hidden" name="game_id" value="{{ $game->id }}"> @endif

                    <p class="text-sm text-gray-600">{{ __('Game') }}: <strong class="text-gray-900">{{ $game->name }}</strong></p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="name">{{ __('Name') }}</label>
                            <input id="name" name="name" type="text" required maxlength="120" class="{{ $input }}" value="{{ old('name', $box?->name) }}" placeholder="{{ __('Lucky Diamond Box') }}" />
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>
                        <div>
                            <label class="{{ $label }}" for="price">{{ __('Price (USD)') }}</label>
                            <input id="price" name="price" type="text" inputmode="decimal" required class="{{ $input }}" x-model="price" />
                            <x-input-error :messages="$errors->get('price')" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="description">{{ __('Short text for customers') }} <span class="text-gray-400">{{ __('(optional)') }}</span></label>
                            <input id="description" name="description" type="text" maxlength="500" class="{{ $input }}" value="{{ old('description', $box?->description) }}" placeholder="{{ __('Try your luck: win up to 5000 diamonds!') }}" />
                            <x-input-error :messages="$errors->get('description')" class="mt-1" />
                        </div>
                        <div>
                            <label class="{{ $label }}" for="sort_order">{{ __('Sort order') }}</label>
                            <input id="sort_order" name="sort_order" type="number" min="0" class="{{ $input }}" value="{{ old('sort_order', $box?->sort_order ?? 0) }}" />
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">{{ __('Prizes and chances') }}</h3>
                        <p class="mt-1 text-xs text-gray-500">{{ __('Give each package that can be won a weight. Chance = weight ÷ total weight. Leave 0 for packages that are not prizes. Customers see the chances.') }}</p>
                        <x-input-error :messages="$errors->get('weights')" class="mt-1" />

                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500">
                                        <th class="py-2 pe-3">{{ __('Package') }}</th><th class="pe-3">{{ __('Cost') }}</th><th class="pe-3">{{ __('Weight') }}</th><th class="pe-3">{{ __('Chance') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($products as $product)
                                        <tr class="border-t" :class="(weights['p{{ $product->id }}'] > 0) ? 'bg-indigo-50' : ''">
                                            <td class="py-2 pe-3">
                                                {{ $product->name }}
                                                @if (! $product->is_available || $product->status !== \App\Enums\CatalogStatus::Active || blank($product->provider_offer_id))
                                                    <span class="ml-1 text-xs text-red-600">{{ __('(not on sale: skipped)') }}</span>
                                                @endif
                                            </td>
                                            <td class="pe-3 whitespace-nowrap">{{ \App\Support\Money::display((string) $product->provider_cost) }}</td>
                                            <td class="pe-3">
                                                <input type="number" min="0" max="1000000" name="weights[{{ $product->id }}]" class="w-24 rounded-md border-gray-300 text-sm"
                                                       x-model.number="weights['p{{ $product->id }}']" />
                                            </td>
                                            <td class="pe-3 whitespace-nowrap" x-text="chance('p{{ $product->id }}')"></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="py-4 text-gray-500">{{ __('This game has no packages yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-2 rounded bg-gray-50 p-3 text-sm sm:grid-cols-3">
                            <div>{{ __('Average prize cost') }}: <strong x-text="money(avgCost())"></strong></div>
                            <div>{{ __('Average profit per box') }}: <strong :class="profit() < 0 ? 'text-red-600' : 'text-green-700'" x-text="money(profit())"></strong></div>
                            <div>{{ __('Biggest prize cost') }}: <strong x-text="money(maxCost())"></strong></div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">{{ __('A single prize may cost more than the box. The average may not: then the box is not sold. Packages that go off sale drop out and the chances of the others grow.') }}</p>
                    </div>

                    <label class="block text-sm text-gray-700">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked($errors->any() ? old('is_active') : ($box?->is_active ?? true))> {{ __('Customers can buy this lucky box') }}
                    </label>

                    <div class="flex items-center gap-3">
                        <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('Save') }}</button>
                        <a href="{{ route('admin.lucky-boxes.index') }}" class="text-sm text-gray-600 hover:underline">{{ __('Cancel') }}</a>
                    </div>
                </form>

                <script>
                    function ktLuckyForm(weights, costs, price) {
                        return {
                            weights: weights, costs: costs, price: price,
                            total() { return Object.values(this.weights).reduce((a, w) => a + (w > 0 ? w : 0), 0); },
                            chance(key) { var t = this.total(), w = this.weights[key] > 0 ? this.weights[key] : 0; return t && w ? (Math.round(w / t * 10000) / 100) + '%' : '—'; },
                            avgCost() { var t = this.total(); if (! t) return 0; var s = 0; for (var k in this.weights) { if (this.weights[k] > 0) s += this.weights[k] * this.costs[k]; } return s / t; },
                            maxCost() { var m = 0; for (var k in this.weights) { if (this.weights[k] > 0) m = Math.max(m, this.costs[k]); } return m; },
                            profit() { return (parseFloat(this.price) || 0) - this.avgCost(); },
                            money(v) { return (v < 0 ? '-$' : '$') + Math.abs(v).toFixed(2); }
                        };
                    }
                </script>
            @endif
        </div>
    </div>
</x-app-layout>
