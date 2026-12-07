<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One verified delivery from a provider. Kept for the history of past deliveries; nothing writes new rows now.
 */
class WebhookEvent extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}