<?php

namespace App\Enums;

/** The two groups customers see when they choose a package. */
enum PackageType: string
{
    case Special = 'special';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Special => 'Special package',
            self::Other => 'Other package',
        };
    }

    /**
     * First guess for a package that nobody has sorted yet: a plain amount ("86", "60 UC", "1.5K Stars") is a
     * normal package, anything with a name of its own ("Weekly Elite Pack", "50 + 5 BONUS") is special.
     */
    public static function guess(string $name): self
    {
        return preg_match('/^\d[\d\s.,]*[KM]?(\s+\p{L}+){0,2}$/u', trim($name)) === 1 ? self::Other : self::Special;
    }
}
