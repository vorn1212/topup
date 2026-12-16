<?php

namespace App\Models;

use App\Enums\CatalogStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * The customer pays one fixed price and gets one of the prizes, picked at random after payment.
 * Only prizes whose package can be delivered right now take part, and the chances shown to customers
 * are always worked out from exactly those prizes.
 */
class LuckyBox extends Model
{
    protected $fillable = ['game_id', 'name', 'description', 'price', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function prizes(): HasMany
    {
        return $this->hasMany(LuckyBoxPrize::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Prizes that can be delivered now, biggest chance first. Load prizes.product before calling in a loop. */
    public function availablePrizes(): Collection
    {
        return $this->prizes
            ->filter(fn (LuckyBoxPrize $prize) => $prize->weight > 0
                && $prize->product
                && $prize->product->status === CatalogStatus::Active
                && $prize->product->is_available
                && filled($prize->product->provider_offer_id))
            ->sortByDesc('weight')
            ->values();
    }

    /**
     * What one sale costs on average: every prize's provider cost times its chance.
     *
     * @param  Collection<int,LuckyBoxPrize>|null  $prizes
     */
    public function expectedCost(?Collection $prizes = null): ?string
    {
        $prizes ??= $this->availablePrizes();
        $total = (int) $prizes->sum('weight');

        if ($total <= 0) {
            return null;
        }

        $sum = $prizes->reduce(
            fn (string $carry, LuckyBoxPrize $p) => Money::add($carry, Money::mul((string) $p->product->provider_cost, (string) $p->weight)),
            '0'
        );

        return Money::div($sum, (string) $total);
    }

    /**
     * The chance of each prize on sale, in percent with up to 2 decimals.
     *
     * @return list<array{prize:LuckyBoxPrize,percent:string}>
     */
    public function chances(?Collection $prizes = null): array
    {
        $prizes ??= $this->availablePrizes();
        $total = (int) $prizes->sum('weight');

        return $prizes->map(fn (LuckyBoxPrize $p) => [
            'prize' => $p,
            'percent' => rtrim(rtrim(Money::round(Money::div(Money::mul((string) $p->weight, '100'), (string) $total), 2), '0'), '.'),
        ])->all();
    }

    /**
     * May customers buy it now? It must be switched on, have a prize on sale, and not lose money on average.
     * A single prize may cost more than the box (that is the jackpot); the average may not.
     */
    public function isSellable(): bool
    {
        $prizes = $this->availablePrizes();
        $expected = $this->expectedCost($prizes);

        return $this->is_active
            && Money::cmp((string) $this->price, '0') > 0
            && $expected !== null
            && Money::cmp($expected, (string) $this->price) <= 0;
    }

    /** The most a single sale can cost the shop (for the provider balance check). */
    public function highestCost(): string
    {
        return Money::normalize((string) ($this->availablePrizes()->max(fn ($p) => (string) $p->product->provider_cost) ?? '0'));
    }

    /** Pick one prize at random by weight, with a secure random number. */
    public function draw(): Product
    {
        $prizes = $this->availablePrizes();
        $roll = random_int(1, max(1, (int) $prizes->sum('weight')));

        foreach ($prizes as $prize) {
            $roll -= $prize->weight;

            if ($roll <= 0) {
                return $prize->product;
            }
        }

        throw new \LogicException('A lucky box without prizes cannot be drawn.');
    }
}
