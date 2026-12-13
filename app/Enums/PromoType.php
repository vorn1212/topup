<?php

namespace App\Enums;

enum PromoType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Percent off (%)',
            self::Fixed => 'Amount off (USD)',
        };
    }
}
