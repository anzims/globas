<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Показатели из отчёта: коды строк РСБУ.
 */
final class Metrics
{
    public const REVENUE = 2110;

    public const PROFIT = 2400;

    public const FIXED_ASSETS = 1150;

    /**
     * @param  list<array<string, mixed>>  $valueList
     */
    public static function balanceLine(array $valueList, int $codeLine): ?RankedNumber
    {
        foreach ($valueList as $row) {
            $item = $row['item'] ?? null;

            if (is_array($item) && (int) ($item['codeLine'] ?? 0) === $codeLine) {
                return RankedNumber::from($row['value'] ?? null);
            }
        }

        return null;
    }
}
