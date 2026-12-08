<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Deposits') }}</h2>
    </x-slot>

    <x-admin-nav />

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <form method="GET" class="flex flex-wrap items-end gap-3 bg-white shadow-sm sm:rounded-lg p-4">
                <div>
                    <label class="block text-xs text-gray-500">{{ __('Search') }}</label>
                    <input type="text" name="q" value="{{ $q }}" placeholder="{{ __('Deposit no., e-mail, ABA transaction') }}" class="rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-500">{{ __('Status') }}</label>
                    <select name="status" class="rounded-md border-gray-300 text-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Enums\DepositStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($status === $case)>{{ __($case->label()) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">{{ __('Filter') }}</button>
                <a href="{{ route('admin.deposits.index') }}" class="text-sm text-gray-500 hover:underline">{{ __('Reset') }}</a>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="p-3">{{ __('Deposit') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Payment step') }}</th><th>{{ __('Method / transaction') }}</th><th>{{ __('Created') }}</th><th>{{ __('Paid') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deposits as $deposit)
                            <tr class="border-t">
                                <td class="p-3 font-medium text-gray-900">{{ $deposit->deposit_number }}</td>
                                <td>{{ $deposit->user->email }}</td>
                                <td>{{ \App\Support\Money::display((string) $deposit->amount, $deposit->currency) }}</td>
                                <td><x-status-badge :status="$deposit->status->value" /></td>
                                <td class="text-xs text-gray-600">{{ $deposit->gateway_stage ?? '-' }}@if ($deposit->gateway_error) <span class="text-red-600">({{ $deposit->gateway_error }})</span>@endif</td>
                                <td class="text-xs">
                                    <span class="text-gray-700">{{ __(\App\Services\Payment\DepositService::METHOD_LABELS[$deposit->payment_method] ?? $deposit->payment_method) }}</span>
                                    <span class="block max-w-[14rem] truncate font-mono text-gray-500" title="{{ $deposit->aba_transaction_id }}">{{ $deposit->aba_transaction_id ?? '-' }}</span>
                                </td>
                                <td>{{ $deposit->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $deposit->paid_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr class="border-t"><td colspan="8" class="p-4 text-gray-500">{{ __('No deposits found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $deposits->links() }}
        </div>
    </div>
</x-app-layout>
