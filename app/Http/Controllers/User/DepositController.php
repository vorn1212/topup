<?php

namespace App\Http\Controllers\User;

use App\Enums\DepositStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DepositRequest;
use App\Models\WalletDeposit;
use App\Services\Payment\BakongPaymentService;
use App\Services\Payment\DepositService;
use App\Services\Wallet\WalletService;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function create(Request $request, WalletService $wallets): View
    {
        $user = $request->user();
        $wallet = $wallets->createWallet($user);

        return view('wallet.deposit', [
            'user' => $user,
            'wallet' => $wallet,
            'balance' => $wallets->getBalance($wallet),
            'deposits' => WalletDeposit::query()
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
            'min' => (string) config('topup.deposit.min'),
            'max' => (string) config('topup.deposit.max'),
            'gatewayReady' => BakongPaymentService::ready(),
        ]);
    }

    public function store(DepositRequest $request, BakongPaymentService $bakong): RedirectResponse
    {
        $user = $request->user();

        if (! BakongPaymentService::ready()) {
            return back()->withInput()->with('error', 'Payments are temporarily unavailable. Please try again later.');
        }

        // One open payment QR per user.
        $open = WalletDeposit::query()
            ->where('user_id', $user->id)
            ->where('payment_method', DepositService::METHOD_BAKONG)
            ->where('gateway_stage', DepositService::STAGE_QR_READY)
            ->where('qr_expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($open) {
            return redirect()
                ->route('wallet.deposit.show', $open->deposit_number)
                ->with('error', 'You already have a deposit in progress. Finish it or wait for it to expire.');
        }

        $deposit = $bakong->open($user, (string) $request->validated('amount'));

        return redirect()->route('wallet.deposit.show', $deposit->deposit_number);
    }

    public function show(Request $request, string $depositNumber): View
    {
        $deposit = $this->ownDeposit($request, $depositNumber);

        return view('wallet.deposit-show', [
            'deposit' => $deposit,
            'statusUrl' => route('wallet.deposit.status', $deposit->deposit_number),
            'simulateUrl' => BakongPaymentService::fakeMode() ? route('wallet.deposit.simulate', $deposit->deposit_number) : null,
        ]);
    }

    public function status(Request $request, string $depositNumber, BakongPaymentService $bakong, WalletService $wallets): JsonResponse
    {
        $deposit = $bakong->check($this->ownDeposit($request, $depositNumber));

        $qrValid = $deposit->gateway_stage === DepositService::STAGE_QR_READY
            && $deposit->qr_expires_at?->isFuture();

        return ApiResponse::success([
            'status' => $deposit->status->value,
            'stage' => $deposit->gateway_stage,
            'amount' => Money::format((string) $deposit->amount, $deposit->currency),
            'qr_url' => $qrValid ? route('wallet.deposit.qr', $deposit->deposit_number) : null,
            'seconds_left' => $qrValid ? max(0, (int) now()->diffInSeconds($deposit->qr_expires_at, false)) : null,
            'balance' => $deposit->status === DepositStatus::Paid
                ? Money::format($wallets->getBalance($deposit->wallet), $deposit->currency)
                : null,
        ]);
    }

    public function qr(Request $request, string $depositNumber, BakongPaymentService $bakong): Response
    {
        $deposit = $this->ownDeposit($request, $depositNumber);

        abort_unless($bakong->isOpen($deposit) && $deposit->qr_expires_at?->isFuture(), 404);

        return response($bakong->qrSvg($deposit), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Local testing only (BAKONG_FAKE=true, never in production): act as if the customer paid. */
    public function simulate(Request $request, string $depositNumber, BakongPaymentService $bakong): JsonResponse
    {
        $bakong->simulatePayment($this->ownDeposit($request, $depositNumber));

        return ApiResponse::success(['simulated' => true]);
    }

    private function ownDeposit(Request $request, string $depositNumber): WalletDeposit
    {
        return WalletDeposit::query()
            ->where('user_id', $request->user()->id)
            ->where('deposit_number', $depositNumber)
            ->firstOrFail();
    }
}
