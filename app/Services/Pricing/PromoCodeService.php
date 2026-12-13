<?php

namespace App\Services\Pricing;

use App\Enums\DepositStatus;
use App\Enums\PromoType;
use App\Exceptions\OrderRejectedException;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\WalletDeposit;
use App\Support\Money;

/** Decides whether a promo code may be used and what a package costs with it. */
class PromoCodeService
{
    /** A QR payment that is open or just paid holds its use this long, until its order exists. */
    private const HOLD_MINUTES = 30;

    /**
     * The code, when this customer may use it now. With $lock it must run inside a transaction: the code's
     * row is locked, so two orders at the same moment cannot both take the last use.
     *
     * A limit per customer counts by in-game ID for everybody, and by account too for a signed-in customer.
     *
     * @param  string|null  $player  the in-game ID, from PlayerFields::identity()
     *
     * @throws OrderRejectedException with a reason that is safe to show
     */
    public function usable(string $code, ?User $user, ?string $player, bool $lock = false): PromoCode
    {
        $promo = PromoCode::query()
            ->where('code', strtoupper(trim($code)))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();

        if (! $promo || ! $promo->is_active || $promo->starts_at?->isFuture()) {
            throw new OrderRejectedException('This promo code is not valid.');
        }

        if ($promo->expires_at?->isPast()) {
            throw new OrderRejectedException('This promo code has expired.');
        }

        if ($promo->max_uses !== null && $promo->usedOrders()->count() + $this->held($promo) >= $promo->max_uses) {
            throw new OrderRejectedException('This promo code has been fully used.');
        }

        if ($promo->max_uses_per_user !== null) {
            if ($user === null && $player === null) {
                throw new OrderRejectedException('Please enter your in-game ID first, then apply the code.');
            }

            if ($player !== null) {
                $used = $promo->usedOrders()->where('promo_player', $player)->count();

                if ($used >= $promo->max_uses_per_user) {
                    throw new OrderRejectedException('This promo code was already used for this in-game ID.');
                }

                if ($used + $this->held($promo, player: $player) >= $promo->max_uses_per_user) {
                    throw new OrderRejectedException('A payment with this promo code is already open for this in-game ID. Finish it, or wait a few minutes and try again.');
                }
            }

            if ($user !== null
                && $promo->usedOrders()->where('user_id', $user->id)->count() + $this->held($promo, $user) >= $promo->max_uses_per_user) {
                throw new OrderRejectedException('You have already used this promo code.');
            }
        }

        return $promo;
    }

    /**
     * The price of a package with the code, or null when the code gives nothing on it.
     * The discount is in whole cents and never takes the price below the provider cost or to zero.
     *
     * @return array{id:int,code:string,discount:string,price:string}|null
     */
    public function quote(PromoCode $promo, Product $product): ?array
    {
        $price = Money::normalize((string) $product->selling_price);

        // Every code belongs to one game. An old code without a game works nowhere until one is chosen.
        if ($promo->game_id !== $product->game_id
            || ($promo->min_price !== null && Money::cmp($price, (string) $promo->min_price) < 0)) {
            return null;
        }

        $discount = $promo->type === PromoType::Percent
            ? Money::div(Money::mul($price, (string) $promo->value), '100')
            : (string) $promo->value;
        $discount = Money::round($discount, 2);

        foreach ([Money::sub($price, (string) $product->provider_cost), Money::sub($price, '0.01')] as $limit) {
            if (Money::cmp($discount, $limit) > 0) {
                $discount = bcadd($limit, '0', 2); // cuts, never rounds up past the limit
            }
        }

        if (Money::cmp($discount, '0.01') < 0) {
            return null;
        }

        return [
            'id' => $promo->id,
            'code' => $promo->code,
            'discount' => Money::normalize($discount),
            'price' => Money::sub($price, $discount),
        ];
    }

    /**
     * @return array{id:int,code:string,discount:string,price:string,player:?string}
     *
     * @throws OrderRejectedException
     */
    public function quoteFor(string $code, ?User $user, ?string $player, Product $product, bool $lock = false): array
    {
        $quote = $this->quote($this->usable($code, $user, $player, $lock), $product)
            ?? throw new OrderRejectedException('This promo code does not work with this package.');

        return $quote + ['player' => $player];
    }

    /** QR payments that got the discount but have no order yet. */
    private function held(PromoCode $promo, ?User $user = null, ?string $player = null): int
    {
        return WalletDeposit::query()
            ->where('created_at', '>', now()->subMinutes(self::HOLD_MINUTES))
            ->whereIn('status', [DepositStatus::Pending->value, DepositStatus::Processing->value, DepositStatus::Paid->value])
            ->where('metadata->checkout->promo->id', $promo->id)
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->get(['id', 'metadata'])
            ->map(fn ($d) => $d->metadata['checkout'])
            ->filter(fn ($c) => empty($c['order_number']) && empty($c['error'])
                && ($player === null || ($c['promo']['player'] ?? null) === $player))
            ->count();
    }
}
