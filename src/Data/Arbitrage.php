<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class Arbitrage
{
    /**
     * @param  list<ArbitrageRow>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['arbitrationStatistics'] ?? null) as $row) {
            $items[] = ArbitrageRow::fromArray($row);
        }

        return new self($items);
    }

    /**
     * Сводка по делам, где компания — ответчик.
     *
     * @return array{count: int, sum: float}
     */
    public function asDefendant(): array
    {
        $count = 0;
        $sum = 0.0;

        foreach ($this->items as $row) {
            if ($row->side === 'В качестве ответчика') {
                $count += $row->count ?? 0;
                $sum += $row->sum ?? 0.0;
            }
        }

        return ['count' => $count, 'sum' => $sum];
    }

    /**
     * @return array{count: int, sum: float}
     */
    public function bankruptcy(): array
    {
        $count = 0;
        $sum = 0.0;

        foreach ($this->items as $row) {
            if ($row->caseType === 'О несостоятельности (банкротстве) организаций и граждан') {
                $count += $row->count ?? 0;
                $sum += $row->sum ?? 0.0;
            }
        }

        return ['count' => $count, 'sum' => $sum];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * Сколько записей попадает в текущий и три предыдущих года.
     */
    public function recentCount(int $years = 3, ?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $from = $now->year - $years;

        $count = 0;

        foreach ($this->items as $row) {
            if ($row->year !== null && $row->year >= $from) {
                $count++;
            }
        }

        return $count;
    }
}
