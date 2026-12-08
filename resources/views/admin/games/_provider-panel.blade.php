@can('provider.manage')
    <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
        <h3 class="font-semibold text-gray-900">{{ __('Provider (:name)', ['name' => ucfirst($game->provider)]) }}</h3>

        @if ($game->provider !== config('topup.provider'))
            <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                {{ __('This game is assigned to :name. G2Bulk offers are separate and cannot be imported into this provider panel.', ['name' => ucfirst($game->provider)]) }}
                {{ __('To use G2Bulk, open') }} <a href="{{ route('admin.provider.index') }}" class="font-semibold underline">{{ __('Provider (:name)', ['name' => ucfirst(config('topup.provider'))]) }}</a>{{ __(', then create a game from its category list.') }}
            </div>
        @endif

        @if (blank($game->provider_category_id))
            <p class="text-sm text-gray-600">
                {{ __('This game is not linked to a provider category. Link it from') }}
                <a href="{{ route('admin.provider.index') }}" class="text-indigo-600 hover:underline">{{ __('Provider') }}</a>{{ __(', or type a category ID above and save.') }}
            </p>
        @else
            <p class="text-sm text-gray-700">
                {{ __('Linked category:') }} <code>{{ $game->provider_category_id }}</code>
                @if ($mirror) · {{ $mirror->name }} @endif
                · {{ __(':count offer(s) mirrored', ['count' => $offerCount]) }} · {{ __(':count product(s) linked', ['count' => $importedCount]) }}
                @if ($mirror?->synced_at) · {{ __('synced :time', ['time' => $mirror->synced_at->diffForHumans()]) }} @endif
            </p>

            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('admin.games.provider.refresh', $game) }}">
                    @csrf
                    <button class="rounded-md border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">{{ __('Refresh from provider') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.games.provider.fields', $game) }}">
                    @csrf
                    <button class="rounded-md border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">{{ __('Import player fields') }}</button>
                </form>
            </div>

            @can('pricing.manage')
                <form method="POST" action="{{ route('admin.games.provider.offers', $game) }}" class="rounded-md border border-gray-200 p-4 space-y-3">
                    @csrf
                    <p class="text-sm font-medium text-gray-900">{{ __('Import offers as products') }}</p>
                    <p class="text-xs text-gray-500">{{ __('Creates a product for every offer that is not a product yet. Existing products are never changed. Prices are calculated from the provider cost plus your markup.') }}</p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs text-gray-500" for="import_markup_type">{{ __('Markup type') }}</label>
                            <select id="import_markup_type" name="markup_type" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm">
                                <option value="percent_markup" @selected(old('markup_type') === 'percent_markup')>{{ __('Percentage over cost') }}</option>
                                <option value="fixed_markup" @selected(old('markup_type') === 'fixed_markup')>{{ __('Fixed amount over cost (USD)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500" for="import_markup_value">{{ __('Markup value') }}</label>
                            <input id="import_markup_value" name="markup_value" type="text" inputmode="decimal" required
                                   value="{{ old('markup_value', '10') }}" placeholder="{{ __('10 (percent) or 0.25 (USD)') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm" />
                            <x-input-error :messages="$errors->get('markup_value')" class="mt-1" />
                        </div>
                        <label class="flex items-end pb-2 text-sm text-gray-700">
                            <input type="checkbox" name="make_active" value="1" class="mr-2 rounded border-gray-300" checked> {{ __('Make products active') }}
                        </label>
                    </div>

                    <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('Import offers') }}</button>
                </form>
            @endcan
        @endif
    </div>
@endcan
