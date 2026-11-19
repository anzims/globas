<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class Leasing
{
    /**
     * @param  list<LeaseNotification>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['notificationList'] ?? null) as $row) {
            $items[] = LeaseNotification::fromArray($row);
        }

        usort($items, fn (LeaseNotification $a, LeaseNotification $b) => $b->date <=> $a->date);

        return new self($items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * Статистика по типам сообщений: всего / за 3 года / за 12 месяцев.
     *
     * @return array{types: list<string>, all: array<string, int>, three_years: array<string, int>, twelve_months: array<string, int>, total: array{all: int, three_years: int, twelve_months: int}}
     */
    public function statistics(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $threeYearsAgo = $now->subYears(3);
        $twelveMonthsAgo = $now->subMonths(12);

        $types = [];
        $all = [];
        $three = [];
        $twelve = [];

        foreach ($this->items as $item) {
            $type = $item->type ?? 'Без типа';
            $types[$type] = true;

            $all[$type] = ($all[$type] ?? 0) + 1;

            if ($item->date !== null && $item->date >= $threeYearsAgo) {
                $three[$type] = ($three[$type] ?? 0) + 1;
            }

            if ($item->date !== null && $item->date >= $twelveMonthsAgo) {
                $twelve[$type] = ($twelve[$type] ?? 0) + 1;
            }
        }

        return [
            'types' => array_keys($types),
            'all' => $all,
            'three_years' => $three,
            'twelve_months' => $twelve,
            'total' => [
                'all' => array_sum($all),
                'three_years' => array_sum($three),
                'twelve_months' => array_sum($twelve),
            ],
        ];
    }
}
