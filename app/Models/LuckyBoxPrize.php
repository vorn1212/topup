<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One package a lucky box can give. Its chance is its weight divided by the total weight on sale. */
class LuckyBoxPrize extends Model
{
    protected $fillable = ['product_id', 'weight'];

    protected function casts(): array
    {
        return ['weight' => 'integer'];
    }

    public function luckyBox(): BelongsTo
    {
        return $this->belongsTo(LuckyBox::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
