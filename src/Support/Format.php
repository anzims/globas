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
     * Ранговое сокращение как в lara11 (Shared::numericalRank):
     * «473.97 млн», «1.14 млрд», «2.5 тыс.». Точка — десятичный разделитель.
     *
     * @return array{value: string, rank: string}
     */
    public static function rank(int|float $number): array
    {
        $number = (float) $number;

        [$value, $rank] = match (true) {
            $number > 1_000_000_000 => [round($number / 1_000_000_000, 2), ' млрд'],
            $number > 1_000_000 => [round($number / 1_000_000, 2), ' млн'],
            $number > 10_000 => [round($number / 1_000, 2), ' тыс.'],
            default => [$number, ''],
        };

        return ['value' => (string) $value, 'rank' => $rank];
    }

    /**
     * Деньги полностью, без рангов: «454 206 000 ₽».
     */
    public static function money(?RankedNumber $number, string $suffix = ' ₽'): ?string
    {
        return $number === null ? null : $number->full().$suffix;
    }

    /**
     * Срок жизни с даты регистрации: «21 год».
     */
    public static function lifetime(?CarbonImmutable $date, ?CarbonImmutable $now = null): ?string
    {
        if ($date === null) {
            return null;
        }

        $years = (int) floor(abs(($now ?? CarbonImmutable::now())->diffInYears($date)));

        return $years.' '.Declension::years($years);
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
