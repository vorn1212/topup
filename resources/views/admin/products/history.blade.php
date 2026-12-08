<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Price history: :product', ['product' => $product->name]) }}</h2>
    </x-slot>

    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="p-3">{{ __('When') }}</th><th>{{ __('Admin') }}</th><th>{{ __('Selling price') }}</th><th>{{ __('Cost') }}</th><th>{{ __('Markup') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Reason') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($histories as $history)
                            <tr class="border-t align-top">
                                <td class="p-3 whitespace-nowrap">{{ $history->created_at?->format('M d, Y H:i') }}</td>
                                <td>{{ $history->admin?->email ?? __('System') }}</td>
                                <td class="whitespace-nowrap">
                                    {{ \App\Support\Money::display((string) $history->old_price) }} →
                                    <strong>{{ \App\Support\Money::display((string) $history->new_price) }}</strong>
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ \App\Support\Money::display((string) $history->old_cost) }} → {{ \App\Support\Money::display((string) $history->new_cost) }}
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ \App\Support\Money::display((string) $history->old_markup) }} → {{ \App\Support\Money::display((string) $history->new_markup) }}
                                </td>
                                <td class="text-xs text-gray-500">{{ str_replace('_', ' ', $history->new_markup_type) }}</td>
                                <td>
                                    {{ $history->reason }}
                                    @if ($history->batch_id)
                                        <span class="block text-xs text-gray-400">{{ __('batch :id', ['id' => \Illuminate\Support\Str::limit($history->batch_id, 8, '')]) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-6 text-center text-gray-500">{{ __('No price changes yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $histories->links() }}

            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm text-indigo-600 hover:underline">← {{ __('Back to product') }}</a>
        </div>
    </div>
</x-app-layout>
