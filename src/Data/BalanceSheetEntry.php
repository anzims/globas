<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Metrics;
use Anzims\Globas\Support\RankedNumber;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class BalanceSheetEntry
{
    public function __construct(
        public ?CarbonImmutable $date = null,
        public ?int $year = null,
        public ?string $currencyCode = null,
        public ?RankedNumber $revenue = null,
        public ?RankedNumber $profit = null,
        public ?RankedNumber $fixedAssets = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $date = Values::date($data['accountClosingDate'] ?? null);
        $valueList = Values::rows($data['balanceSheetValueList'] ?? null);
        $currency = Values::map($data['currency'] ?? null);
        $currencyCode = Values::str($currency['currencyCode'] ?? null) ?? Values::str($data['currencySign'] ?? null);

        return new self(
            date: $date,
            year: $date?->year,
            currencyCode: $currencyCode === 'RUB' ? '₽' : $currencyCode,
            revenue: Metrics::balanceLine($valueList, Metrics::REVENUE),
            profit: Metrics::balanceLine($valueList, Metrics::PROFIT),
            fixedAssets: Metrics::balanceLine($valueList, Metrics::FIXED_ASSETS),
        );
    }
}
