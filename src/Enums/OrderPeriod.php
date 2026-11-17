<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

use Carbon\CarbonImmutable;

/**
 * Периоды списка заказов (`Order/GetList`).
 */
enum OrderPeriod: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case LastWeek = 'lastweek';
    case LastMonth = 'lastmonth';

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        return match ($this) {
            self::Day => [$now->startOfDay(), $now->endOfDay()],
            self::Week => [$now->startOfWeek(), $now->endOfWeek()],
            self::Month => [$now->startOfMonth(), $now->endOfMonth()],
            self::LastWeek => [$now->subWeek()->startOfWeek(), $now->subWeek()->endOfWeek()],
            self::LastMonth => [$now->subMonth()->startOfMonth(), $now->subMonth()->endOfMonth()],
        };
    }
}
