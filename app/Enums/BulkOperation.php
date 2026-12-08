<?php

namespace App\Enums;

use App\Support\Money;

enum BulkOperation: string
{
    case AddAmount = 'add_amount';
    case AddPercent = 'add_percent';
    case SetMarkupPercent = 'set_markup_percent';
    case SetMarkupAmount = 'set_markup_amount';
    case SetFixedPrice = 'set_fixed_price';

    public function label(): string
    {
        return match ($this) {
            self::AddAmount => 'Increase / decrease price by an amount (USD)',
            self::AddPercent => 'Increase / decrease price by a percentage',
            self::SetMarkupPercent => 'Set percentage markup over cost',
            self::SetMarkupAmount => 'Set fixed markup over cost (USD)',
            self::SetFixedPrice => 'Set a fixed selling price (USD)',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::AddAmount => 'e.g. 0.10 or -0.10',
            self::AddPercent => 'e.g. 5 or -5 (percent)',
            self::SetMarkupPercent => 'e.g. 20 (percent over cost)',
            self::SetMarkupAmount => 'e.g. 0.25 (USD over cost)',
            self::SetFixedPrice => 'e.g. 1.00 (USD)',
        };
    }

    /** Human description of what will happen. $value must already be validated. */
    public function describe(string $value): string
    {
        $sign = str_starts_with($value, '-') ? '−' : '+';
        $abs = ltrim($value, '-');

        // Translated with placeholders so the amount is never touched by the translation.
        return match ($this) {
            self::AddAmount => __('Change every selected selling price by :amount', ['amount' => $sign.Money::display($abs)]),
            self::AddPercent => __('Change every selected selling price by :amount', ['amount' => "{$sign}{$abs}%"]),
            self::SetMarkupPercent => __('Set the markup of every selected product to :amount over cost', ['amount' => "{$abs}%"]),
            self::SetMarkupAmount => __('Set the markup of every selected product to :amount over cost', ['amount' => Money::display($abs)]),
            self::SetFixedPrice => __('Set the selling price of every selected product to :amount', ['amount' => Money::display($abs)]),
        };
    }
}