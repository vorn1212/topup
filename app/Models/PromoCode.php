<?php

namespace App\Models;

use App\Enums\PromoType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    /** Order statuses that give the use back: the customer got their money back. */
    public const RELEASED = ['failed', 'refunding', 'refunded', 'cancelled'];

    protected $fillable = [
        'code', 'type', 'value', 'min_price', 'game_id', 'max_uses', 'max_uses_per_user',
        'starts_at', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromoType::class,
            'value' => 'decimal:4',
            'min_price' => 'decimal:4',
            'max_uses' => 'integer',
            'max_uses_per_user' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Orders that count as a use of this code. */
    public function usedOrders(): HasMany
    {
        return $this->orders()->whereNotIn('status', self::RELEASED);
    }

    /** "10%" or "$0.50". */
    public function valueLabel(): string
    {
        return $this->type === PromoType::Percent
            ? rtrim(rtrim((string) $this->value, '0'), '.').'%'
            : Money::display((string) $this->value);
    }
}
