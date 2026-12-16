<?php

namespace App\Http\Controllers\Site;

use App\Contracts\TopUpProvider;
use App\Enums\CatalogStatus;
use App\Enums\DepositStatus;
use App\Exceptions\OrderRejectedException;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameField;
use App\Models\LuckyBox;
use App\Models\Order;
use App\Models\Product;
use App\Models\WalletDeposit;
use App\Services\Checkout\CheckoutService;
use App\Services\Payment\BakongPaymentService;
use App\Services\Payment\DepositService;
use App\Services\Pricing\PromoCodeService;
use App\Services\TopUp\PlayerFields;
use App\Services\TopUp\ProviderBalanceMonitor;
use App\Support\ApiResponse;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Top up without an account: enter the player details, scan the QR, the top-up starts after payment. */
class CheckoutController extends Controller
{
    private const FINAL_ORDER = ['completed', 'refunded', 'cancelled'];

    /** Open payment pages one network address may have at the same time. */
    private const MAX_OPEN_PER_IP = 3;

    public function store(Request $request, CheckoutService $checkout, TopUpProvider $provider, PromoCodeService $promos): RedirectResponse
    {
        $data = $request->validate([
            'game' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/'],
            'product_id' => ['required_without:lucky_box_id', 'nullable', 'integer', 'min:1'],
            'lucky_box_id' => ['nullable', 'integer', 'min:1'],
            'fields' => ['nullable', 'array'],
            'expected_price' => ['nullable', 'regex:/^\d{1,14}(\.\d{1,4})?$/'],
            'promo_code' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();

        if ($user && ! $user->canTransact()) {
            return back()->withInput()->with('error', 'Your account cannot place orders. Please contact support.');
        }

        if (! $provider->isConfigured()) {
            return back()->withInput()->with('error', 'Ordering is temporarily unavailable. Please try again later.');
        }

        if (! BakongPaymentService::ready()) {
            return back()->withInput()->with('error', 'Payments are temporarily unavailable. Please try again later.');
        }

        $game = Game::query()->active()->where('slug', $data['game'])->with('fields')->first();

        if (! $game || blank($game->provider_category_id)) {
            return back()->withInput()->with('error', 'This game is not available for ordering right now.');
        }

        $input = collect((array) ($data['fields'] ?? []))
            ->map(fn ($value) => is_scalar($value) ? (string) $value : '')
            ->all();

        $validator = PlayerFields::validator($game, $input);
        $validator->validate();
        $fields = PlayerFields::clean($game, $validator->validated());

        if (filled($data['lucky_box_id'] ?? null)) {
            return $this->startLuckyBox($request, $checkout, $game, (int) $data['lucky_box_id'], $fields, $data['expected_price'] ?? null);
        }

        $product = Product::query()->where('game_id', $game->id)->whereKey((int) $data['product_id'])->first();

        if (! $product
            || $product->status !== CatalogStatus::Active
            || ! $product->is_available
            || blank($product->provider_offer_id)) {
            return back()->withInput()->with('error', 'This package is not available right now.');
        }

        $price = Money::normalize((string) $product->selling_price);
        $cost = Money::normalize((string) $product->provider_cost);

        // Below cost only as a super-admin-approved promotion whose cost has not risen since.
        if (! $product->hasSellablePrice()
            || app(ProviderBalanceMonitor::class)->blocks($cost, $game->provider)) {
            return back()->withInput()->with('error', 'This package is temporarily unavailable. Please try again later.');
        }

        $code = $data['promo_code'] ?? null;
        $player = PlayerFields::identity($fields);

        if (filled($code)) {
            try {
                $price = $promos->quoteFor($code, $user, $player, $product)['price'];
            } catch (OrderRejectedException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        if (filled($data['expected_price'] ?? null) && Money::cmp($data['expected_price'], $price) !== 0) {
            return back()->withInput()->with(
                'error',
                'The price changed to '.Money::display($price).'. Please check it and confirm again.'
            );
        }

        if ($this->openFromThisAddress($request->ip()) >= self::MAX_OPEN_PER_IP) {
            return back()->withInput()->with('error', 'Too many payments are open from your network. Please finish them or wait for them to expire.');
        }

        if (filled($code)) {
            // One at a time per code: the open payment holds its use before the next customer is checked.
            try {
                $deposit = Cache::lock('promo-checkout:'.strtoupper(trim($code)), 10)->block(5, fn () => $checkout->start(
                    $user, $game, $product, $fields, $request->ip(), $promos->quoteFor($code, $user, $player, $product)
                ));
            } catch (LockTimeoutException) {
                return back()->withInput()->with('error', 'Please try again in a moment.');
            } catch (OrderRejectedException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        } else {
            $deposit = $checkout->start($user, $game, $product, $fields, $request->ip());
        }

        return redirect()->route('checkout.show', [$deposit->deposit_number, $deposit->metadata['checkout']['token']]);
    }

    /**
     * A lucky box is paid at its own fixed price; promo codes do not apply. The prize is drawn after payment.
     *
     * @param  array<string,string>  $fields
     */
    private function startLuckyBox(Request $request, CheckoutService $checkout, Game $game, int $boxId, array $fields, ?string $expected): RedirectResponse
    {
        $box = LuckyBox::query()->where('game_id', $game->id)->whereKey($boxId)->with('prizes.product')->first();

        if (! $box || ! $box->isSellable()
            || app(ProviderBalanceMonitor::class)->blocks($box->highestCost(), $game->provider)) {
            return back()->withInput()->with('error', 'This lucky box is not available right now.');
        }

        $price = Money::normalize((string) $box->price);

        if (filled($expected) && Money::cmp($expected, $price) !== 0) {
            return back()->withInput()->with('error', 'The price changed to '.Money::display($price).'. Please check it and confirm again.');
        }

        if ($this->openFromThisAddress($request->ip()) >= self::MAX_OPEN_PER_IP) {
            return back()->withInput()->with('error', 'Too many payments are open from your network. Please finish them or wait for them to expire.');
        }

        $deposit = $checkout->start($request->user(), $game, $box, $fields, $request->ip());

        return redirect()->route('checkout.show', [$deposit->deposit_number, $deposit->metadata['checkout']['token']]);
    }

    public function show(string $depositNumber, string $token): View
    {
        $deposit = $this->find($depositNumber, $token);
        $c = $deposit->metadata['checkout'];

        $game = Game::query()->where('slug', $c['game'])->first();
        $labels = $game ? GameField::query()->where('game_id', $game->id)->pluck('label', 'provider_field_name') : collect();

        return view('site.checkout.pay', [
            'deposit' => $deposit,
            'summary' => [
                'game' => $c['game_name'] ?? '',
                'package' => $c['product_name'] ?? '',
                'promo' => $c['promo'] ?? null,
                'fields' => collect((array) ($c['fields'] ?? []))
                    ->mapWithKeys(fn ($value, $name) => [__($labels[$name] ?? $name) => $value])
                    ->all(),
            ],
            'statusUrl' => route('checkout.status', [$depositNumber, $token]),
            'simulateUrl' => BakongPaymentService::fakeMode() ? route('checkout.simulate', [$depositNumber, $token]) : null,
        ]);
    }

    public function status(string $depositNumber, string $token, BakongPaymentService $bakong, CheckoutService $checkout): JsonResponse
    {
        $deposit = $bakong->check($this->find($depositNumber, $token));

        // Paid: start the top-up now instead of waiting for the background job.
        if ($deposit->status === DepositStatus::Paid) {
            $checkout->placeOrder($deposit->id);
            $deposit = $deposit->fresh();
        }

        $c = $deposit->metadata['checkout'];

        $qrValid = $deposit->gateway_stage === DepositService::STAGE_QR_READY
            && $deposit->qr_expires_at?->isFuture();

        $order = null;
        if (! empty($c['order_number'])) {
            $found = Order::query()
                ->where('user_id', $deposit->user_id)
                ->where('order_number', $c['order_number'])
                ->first();

            if ($found) {
                $order = [
                    'number' => $found->order_number,
                    'status' => $found->status->value,
                    'label' => __($found->status->label()),
                    'final' => in_array($found->status->value, self::FINAL_ORDER, true),
                    // A lucky box shows the package that was won.
                    'prize' => $found->lucky_box_name !== null ? $found->product_name : null,
                ];
            }
        }

        return ApiResponse::success([
            'status' => $deposit->status->value,
            'stage' => $deposit->gateway_stage,
            'qr_url' => $qrValid ? route('checkout.qr', [$depositNumber, $token]) : null,
            'seconds_left' => $qrValid ? max(0, (int) now()->diffInSeconds($deposit->qr_expires_at, false)) : null,
            'order' => $order,
            'problem' => ! empty($c['error']),
        ]);
    }

    public function qr(string $depositNumber, string $token, BakongPaymentService $bakong): Response
    {
        $deposit = $this->find($depositNumber, $token);

        abort_unless($bakong->isOpen($deposit) && $deposit->qr_expires_at?->isFuture(), 404);

        return response($bakong->qrSvg($deposit), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Local testing only (BAKONG_FAKE=true, never in production): act as if the customer paid. */
    public function simulate(string $depositNumber, string $token, BakongPaymentService $bakong): JsonResponse
    {
        $bakong->simulatePayment($this->find($depositNumber, $token));

        return ApiResponse::success(['simulated' => true]);
    }

    /** The page address holds a long random token: without it the payment cannot be found. */
    private function find(string $depositNumber, string $token): WalletDeposit
    {
        $deposit = WalletDeposit::query()->where('deposit_number', $depositNumber)->first();
        $expected = $deposit?->metadata['checkout']['token'] ?? null;

        abort_unless(is_string($expected) && hash_equals($expected, $token), 404);

        return $deposit;
    }

    private function openFromThisAddress(?string $ip): int
    {
        if (blank($ip)) {
            return 0;
        }

        return WalletDeposit::query()
            ->where('payment_method', DepositService::METHOD_BAKONG)
            ->where('gateway_stage', DepositService::STAGE_QR_READY)
            ->where('qr_expires_at', '>', now())
            ->get(['id', 'metadata'])
            ->filter(fn ($d) => ($d->metadata['checkout']['ip'] ?? null) === $ip)
            ->count();
    }
}
