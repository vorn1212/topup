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
     * @throws OrderRejectedException with a reason that is safe to show
     */
    public function usable(string $code, ?User $user, bool $lock = false): PromoCode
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

        if ($promo->max_uses !== null && $this->uses($promo) >= $promo->max_uses) {
            throw new OrderRejectedException('This promo code has been fully used.');
        }

        if ($promo->max_uses_per_user !== null) {
            // A visitor gets a new hidden account per payment, so a limit per customer needs a real account.
            if ($user === null) {
                throw new OrderRejectedException('Please log in to use this promo code.');
            }

            if ($this->uses($promo, $user) >= $promo->max_uses_per_user) {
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

        if (($promo->game_id !== null && $promo->game_id !== $product->game_id)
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
     * @return array{id:int,code:string,discount:string,price:string}
     *
     * @throws OrderRejectedException
     */
    public function quoteFor(string $code, ?User $user, Product $product, bool $lock = false): array
    {
        return $this->quote($this->usable($code, $user, $lock), $product)
            ?? throw new OrderRejectedException('This promo code does not work with this package.');
    }

    private function uses(PromoCode $promo, ?User $user = null): int
    {
        $orders = $promo->usedOrders()
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->count();

        // QR payments that got the discount but have no order yet.
        $held = WalletDeposit::query()
            ->where('created_at', '>', now()->subMinutes(self::HOLD_MINUTES))
            ->whereIn('status', [DepositStatus::Pending->value, DepositStatus::Processing->value, DepositStatus::Paid->value])
            ->where('metadata->checkout->promo->id', $promo->id)
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->get(['id', 'metadata'])
            ->filter(fn ($d) => empty($d->metadata['checkout']['order_number']) && empty($d->metadata['checkout']['error']))
            ->count();

        return $orders + $held;
    }
}
