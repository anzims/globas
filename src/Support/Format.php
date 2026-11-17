<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Carbon\CarbonImmutable;

/**
 * Форматирование для шаблонов. Расчёты — здесь, не в Blade.
 */
final class Format
{
    public static function number(int|float|null $value): string
    {
        return $value === null ? '—' : number_format($value, 0, ',', ' ');
    }

    public static function date(?CarbonImmutable $date): ?string
    {
        return $date?->format('d.m.Y');
    }

    /**
     * Человеческая строка полномочий: «с 10.01.2019 по 09.01.2020».
     */
    public static function period(?CarbonImmutable $begin, ?CarbonImmutable $end): ?string
    {
        if ($begin === null && $end === null) {
            return null;
        }

        $line = $begin !== null ? 'с '.$begin->format('d.m.Y') : '';

        if ($end !== null) {
            $line = trim($line.' по '.$end->format('d.m.Y'));
        }

        return $line;
    }
}
