<?php

namespace App\Services\Checkout;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\OrderRejectedException;
use App\Exceptions\PriceChangedException;
use App\Enums\DepositStatus;
use App\Jobs\PlaceCheckoutOrderJob;
use App\Models\Game;
use App\Models\LuckyBox;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WalletDeposit;
use App\Notifications\CheckoutOrderFailedNotification;
use App\Services\Notifications\StaffNotifier;
use App\Services\Payment\BakongPaymentService;
use App\Services\TopUp\OrderService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Pay-by-QR checkout. The customer pays the exact price of one package by Bakong KHQR; when the payment is
 * confirmed the money lands in the wallet of the paying account and the order is placed from it.
 * A visitor without an account gets a one-off hidden account that holds only this payment and order.
 */
class CheckoutService
{
    /** How long a refused order (for example "provider balance low") is retried before staff are told. */
    private const RETRY_MINUTES = 10;

    public function __construct(
        private readonly BakongPaymentService $bakong,
        private readonly OrderService $orders,
    ) {
    }

    /**
     * @param  array<string,string>  $fields  validated player fields
     * @param  array{id:int,code:string,discount:string,price:string,player:?string}|null  $promo  a quote from PromoCodeService
     */
    public function start(?User $user, Game $game, Product|LuckyBox $product, array $fields, ?string $ip, ?array $promo = null): WalletDeposit
    {
        $user ??= $this->makeGuest();

        // A package can cost less than the normal minimum deposit: this payment is exactly the package price.
        config(['topup.deposit.min' => '0.01']);

        $box = $product instanceof LuckyBox ? $product : null;
        $fullPrice = Money::normalize((string) ($box ? $box->price : $product->selling_price));

        $deposit = $this->bakong->open($user, $box ? $fullPrice : ($promo['price'] ?? $fullPrice), ['checkout' => [
            'token' => Str::random(40),
            'game' => $game->slug,
            'game_name' => $game->name,
            'product_id' => $box ? null : $product->id,
            // A lucky box: the prize is drawn when the order is placed, after payment.
            'lucky_box_id' => $box?->id,
            'product_name' => $product->name,
            'fields' => $fields,
            'promo' => $promo && ! $box ? ['id' => $promo['id'], 'code' => $promo['code'], 'discount' => $promo['discount'], 'player' => $promo['player']] : null,
            'ip' => $ip,
            'guest' => $this->isGuest($user),
        ]]);

        // Watches Bakong and places the order even if the customer closes the page after paying.
        PlaceCheckoutOrderJob::dispatch($deposit->id)->delay(now()->addSeconds(10));

        return $deposit;
    }

    public function isGuest(User $user): bool
    {
        return str_ends_with((string) $user->email, '@'.User::GUEST_DOMAIN);
    }

    private function makeGuest(): User
    {
        $user = new User([
            'name' => 'Guest',
            'email' => Str::lower(Str::random(24)).'@'.User::GUEST_DOMAIN,
            'password' => Str::random(48),
        ]);
        $user->forceFill(['role' => 'user', 'status' => 'active'])->save();

        return $user;
    }

    /**
     * Place the order of a paid checkout. Safe to call again and again: the order token makes the
     * order service return the same order, and a failure is recorded once.
     */
    public function placeOrder(int $depositId): ?Order
    {
        $deposit = WalletDeposit::query()->find($depositId);
        $checkout = $deposit?->metadata['checkout'] ?? null;

        if (! $deposit || ! $checkout || $deposit->status !== DepositStatus::Paid) {
            return null;
        }

        if (! empty($checkout['error'])) {
            return null;
        }

        $user = User::query()->find($deposit->user_id);

        try {
            $order = $this->orders->create(
                $user,
                (string) $checkout['game'],
                (int) $checkout['product_id'],
                (array) $checkout['fields'],
                (string) $checkout['token'],
                null,
                $checkout['ip'] ?? null,
                paidPromo: $checkout['promo'] ?? null,
                luckyBoxId: isset($checkout['lucky_box_id']) ? (int) $checkout['lucky_box_id'] : null,
            );
        } catch (OrderRejectedException $e) {
            // Often temporary (provider balance, package switched off): keep trying for a few minutes.
            if ($deposit->paid_at && $deposit->paid_at->gt(now()->subMinutes(self::RETRY_MINUTES))) {
                return null;
            }

            $this->fail($deposit, $e->getMessage());

            return null;
        } catch (InsufficientBalanceException|PriceChangedException|ValidationException $e) {
            $this->fail($deposit, $e instanceof ValidationException ? 'The player details are not valid.' : 'The package price changed after payment.');

            return null;
        } catch (Throwable $e) {
            report($e);

            // The customer has paid: do not keep failing quietly, staff must know.
            if ($deposit->paid_at?->lte(now()->subMinutes(self::RETRY_MINUTES))) {
                $this->fail($deposit, 'A technical error stopped the order. See the log.');
            }

            return null;
        }

        $this->remember($deposit->id, ['order_number' => $order->order_number]);

        return $order;
    }

    /** True while a paid checkout still has to place its order (the job keeps trying). */
    public function waitingForOrder(WalletDeposit $deposit): bool
    {
        $c = $deposit->metadata['checkout'] ?? null;

        return $c !== null && $deposit->status === DepositStatus::Paid && empty($c['order_number']) && empty($c['error']);
    }

    private function fail(WalletDeposit $deposit, string $reason): void
    {
        $first = false;

        DB::transaction(function () use ($deposit, $reason, &$first) {
            $locked = WalletDeposit::query()->whereKey($deposit->id)->lockForUpdate()->first();
            $meta = $locked->metadata ?? [];

            if (! empty($meta['checkout']['error'])) {
                return;
            }

            $meta['checkout']['error'] = $reason;
            $locked->metadata = $meta;
            $locked->save();
            $first = true;
        });

        if ($first) {
            StaffNotifier::send(new CheckoutOrderFailedNotification(
                $deposit->deposit_number,
                Money::format((string) $deposit->amount, (string) $deposit->currency),
                $reason,
            ));
        }
    }

    /** @param array<string,mixed> $values */
    private function remember(int $depositId, array $values): void
    {
        DB::transaction(function () use ($depositId, $values) {
            $locked = WalletDeposit::query()->whereKey($depositId)->lockForUpdate()->firstOrFail();
            $meta = $locked->metadata ?? [];
            $meta['checkout'] = array_merge($meta['checkout'] ?? [], $values);
            $locked->metadata = $meta;
            $locked->save();
        });
    }
}
