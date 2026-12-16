<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Lucky boxes') }}</h2>
            <a href="{{ route('admin.lucky-boxes.create') }}"
               class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('New lucky box') }}</a>
        </div>
    </x-slot>

    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <p class="text-sm text-gray-600">{{ __('The customer pays one price and gets one package of the game, picked at random after payment. Customers see the chance of every prize.') }}</p>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="p-3">{{ __('Name') }}</th><th class="pe-3">{{ __('Game') }}</th><th class="pe-3">{{ __('Price') }}</th><th class="pe-3">{{ __('Prizes') }}</th><th class="pe-3">{{ __('Average profit') }}</th><th class="pe-3">{{ __('Sold') }}</th><th class="pe-3">{{ __('Status') }}</th><th class="p-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($boxes as $box)
                            @php
                                $prizes = $box->availablePrizes();
                                $expected = $box->expectedCost($prizes);
                            @endphp
                            <tr class="border-t">
                                <td class="p-3 font-semibold text-gray-900">{{ $box->name }}</td>
                                <td class="pe-3 text-gray-600">{{ $box->game?->name }}</td>
                                <td class="pe-3">{{ \App\Support\Money::display((string) $box->price) }}</td>
                                <td class="pe-3">{{ $prizes->count() }} / {{ $box->prizes->count() }}</td>
                                <td class="pe-3">
                                    @if ($expected !== null)
                                        @php $profit = \App\Support\Money::sub((string) $box->price, $expected); @endphp
                                        <span class="{{ \App\Support\Money::isNegative($profit) ? 'text-red-600' : 'text-green-700' }}">{{ \App\Support\Money::display($profit) }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="pe-3">{{ $box->sold_count }}</td>
                                <td class="pe-3">
                                    @if (! $box->is_active)
                                        <x-status-badge status="inactive" />
                                    @elseif ($box->isSellable())
                                        <x-status-badge status="active" />
                                    @elseif ($expected === null)
                                        <span class="font-medium text-red-600">{{ __('Not selling: no prize on sale') }}</span>
                                    @else
                                        <span class="font-medium text-red-600">{{ __('Not selling: average prize costs more than the price') }}</span>
                                    @endif
                                </td>
                                <td class="p-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.lucky-boxes.edit', $box) }}" class="text-indigo-600 hover:underline">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.lucky-boxes.toggle', $box) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button class="ml-3 text-gray-600 hover:underline">{{ $box->is_active ? __('Disable') : __('Enable') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.lucky-boxes.destroy', $box) }}" class="inline"
                                          onsubmit="return confirm(@js(__('Delete this lucky box permanently?')));">
                                        @csrf @method('DELETE')
                                        <button class="ml-3 text-red-600 hover:underline">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-6 text-center text-gray-500">{{ __('No lucky boxes yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $boxes->links() }}
        </div>
    </div>
</x-app-layout>
