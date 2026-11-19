<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Русские склонения для подписей.
 */
final class Declension
{
    public static function years(int $years): string
    {
        $mod100 = $years % 100;
        $mod10 = $years % 10;

        if ($mod100 >= 11 && $mod100 <= 14) {
            return 'лет';
        }

        return match ($mod10) {
            1 => 'год',
            2, 3, 4 => 'года',
            default => 'лет',
        };
    }
}
