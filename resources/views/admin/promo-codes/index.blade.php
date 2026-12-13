<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Promo codes') }}</h2>
            <a href="{{ route('admin.promo-codes.create') }}"
               class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('New promo code') }}</a>
        </div>
    </x-slot>

    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="p-3">{{ __('Code') }}</th><th class="pe-3">{{ __('Discount') }}</th><th class="pe-3">{{ __('Game') }}</th><th class="pe-3">{{ __('Used') }}</th><th class="pe-3">{{ __('Discount given') }}</th><th class="pe-3">{{ __('Ends') }}</th><th class="pe-3">{{ __('Status') }}</th><th class="p-3 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($promos as $promo)
                            <tr class="border-t">
                                <td class="p-3 font-mono font-semibold text-gray-900">{{ $promo->code }}</td>
                                <td class="pe-3">{{ $promo->valueLabel() }}</td>
                                <td class="pe-3 text-gray-600">
                                    @if ($promo->game)
                                        {{ $promo->game->name }}
                                    @else
                                        <a href="{{ route('admin.promo-codes.edit', $promo) }}" class="font-medium text-red-600 hover:underline">{{ __('Not working: choose a game') }}</a>
                                    @endif
                                </td>
                                <td class="pe-3">{{ $promo->used_orders_count }}{{ $promo->max_uses !== null ? ' / '.$promo->max_uses : '' }}</td>
                                <td class="pe-3">{{ \App\Support\Money::display((string) ($promo->used_orders_sum_discount_amount ?? '0')) }}</td>
                                <td class="pe-3 whitespace-nowrap">{{ $promo->expires_at?->format('Y-m-d H:i') ?? __('Never') }}</td>
                                <td class="pe-3">
                                    @if ($promo->expires_at?->isPast())
                                        <span class="text-gray-500">{{ __('Expired') }}</span>
                                    @else
                                        <x-status-badge :status="$promo->is_active ? 'active' : 'inactive'" />
                                    @endif
                                </td>
                                <td class="p-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.promo-codes.edit', $promo) }}" class="text-indigo-600 hover:underline">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('admin.promo-codes.toggle', $promo) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button class="ml-3 text-gray-600 hover:underline">{{ $promo->is_active ? __('Disable') : __('Enable') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.promo-codes.destroy', $promo) }}" class="inline"
                                          onsubmit="return confirm(@js(__('Delete this promo code permanently?')));">
                                        @csrf @method('DELETE')
                                        <button class="ml-3 text-red-600 hover:underline">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-6 text-center text-gray-500">{{ __('No promo codes yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $promos->links() }}
        </div>
    </div>
</x-app-layout>
