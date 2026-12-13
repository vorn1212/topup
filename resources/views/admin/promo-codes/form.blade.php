@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm';
    $label = 'block text-sm font-medium text-gray-700';
    $money = fn ($value) => $value === null ? '' : \App\Support\Money::round((string) $value, 2);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $promo ? __('Promo code: :code', ['code' => $promo->code]) : __('New promo code') }}
        </h2>
    </x-slot>

    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            <form method="POST" action="{{ $promo ? route('admin.promo-codes.update', $promo) : route('admin.promo-codes.store') }}"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                @if ($promo) @method('PATCH') @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $label }}" for="code">{{ __('Code') }}</label>
                        <input id="code" name="code" type="text" required maxlength="32" autocomplete="off" class="{{ $input }}" style="text-transform: uppercase" value="{{ old('code', $promo?->code) }}" placeholder="WELCOME10" />
                        <x-input-error :messages="$errors->get('code')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="type">{{ __('Discount type') }}</label>
                        <select id="type" name="type" class="{{ $input }}">
                            @foreach (\App\Enums\PromoType::cases() as $case)
                                <option value="{{ $case->value }}" @selected(old('type', $promo?->type?->value ?? 'percent') === $case->value)>{{ __($case->label()) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="value">{{ __('Value') }}</label>
                        <input id="value" name="value" type="text" inputmode="decimal" required class="{{ $input }}" value="{{ old('value', $money($promo?->value)) }}" placeholder="10" />
                        <x-input-error :messages="$errors->get('value')" class="mt-1" />
                    </div>
                </div>

                <p class="rounded bg-yellow-50 p-3 text-sm text-yellow-800">{{ __('A discount never takes a package below its provider cost. If the code gives more than your profit, the customer gets only the part that fits.') }}</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}" for="game_id">{{ __('Game') }}</label>
                        <select id="game_id" name="game_id" required class="{{ $input }}">
                            <option value="">{{ __('Choose a game') }}</option>
                            @foreach ($games as $game)
                                <option value="{{ $game->id }}" @selected((int) old('game_id', $promo?->game_id) === $game->id)>{{ $game->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('game_id')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="min_price">{{ __('Minimum package price (USD)') }} <span class="text-gray-400">{{ __('(optional)') }}</span></label>
                        <input id="min_price" name="min_price" type="text" inputmode="decimal" class="{{ $input }}" value="{{ old('min_price', $money($promo?->min_price)) }}" />
                        <x-input-error :messages="$errors->get('min_price')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="max_uses">{{ __('Total uses') }} <span class="text-gray-400">{{ __('(blank = no limit)') }}</span></label>
                        <input id="max_uses" name="max_uses" type="number" min="1" class="{{ $input }}" value="{{ old('max_uses', $promo?->max_uses) }}" />
                        <x-input-error :messages="$errors->get('max_uses')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="max_uses_per_user">{{ __('Uses per customer') }} <span class="text-gray-400">{{ __('(blank = no limit)') }}</span></label>
                        <input id="max_uses_per_user" name="max_uses_per_user" type="number" min="1" class="{{ $input }}" value="{{ old('max_uses_per_user', $promo ? $promo->max_uses_per_user : 1) }}" />
                        <p class="mt-1 text-xs text-gray-500">{{ __('Checked by in-game ID, also for visitors who are not logged in. For logged-in customers the account is checked too.') }}</p>
                        <x-input-error :messages="$errors->get('max_uses_per_user')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="starts_at">{{ __('Starts') }} <span class="text-gray-400">{{ __('(optional)') }}</span></label>
                        <input id="starts_at" name="starts_at" type="datetime-local" class="{{ $input }}" value="{{ old('starts_at', $promo?->starts_at?->format('Y-m-d\TH:i')) }}" />
                        <x-input-error :messages="$errors->get('starts_at')" class="mt-1" />
                    </div>
                    <div>
                        <label class="{{ $label }}" for="expires_at">{{ __('Ends') }} <span class="text-gray-400">{{ __('(optional)') }}</span></label>
                        <input id="expires_at" name="expires_at" type="datetime-local" class="{{ $input }}" value="{{ old('expires_at', $promo?->expires_at?->format('Y-m-d\TH:i')) }}" />
                        <x-input-error :messages="$errors->get('expires_at')" class="mt-1" />
                    </div>
                </div>
                <p class="text-xs text-gray-500">{{ __('Times use the website time zone (:zone). It is now :now.', ['zone' => config('app.timezone'), 'now' => now()->format('Y-m-d H:i')]) }}</p>

                <label class="block text-sm text-gray-700">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked($errors->any() ? old('is_active') : ($promo?->is_active ?? true))> {{ __('Customers can use this code') }}
                </label>

                <div class="flex items-center gap-3">
                    <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('Save') }}</button>
                    <a href="{{ route('admin.promo-codes.index') }}" class="text-sm text-gray-600 hover:underline">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
