<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Отчёт по критериям ФНС: берётся ровно один список (detectedCriteriaList)
 * и группируется по типу критерия — как в lara11.
 */
final readonly class CriteriaReport
{
    /**
     * @param  list<CriteriaGroup>  $groups
     */
    public function __construct(public array $groups = []) {}

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        // Как в lara11: берём ровно один список. Плоский список строк тоже
        // поддерживаем — это ответ без обёртки.
        $rows = Values::rows($data['detectedCriteriaList'] ?? null);

        if ($rows === [] && array_is_list($data)) {
            $rows = Values::rows($data);
        }

        $byType = [];
        $titles = [];

        foreach ($rows as $row) {
            $item = CriteriaItem::fromArray($row);
            $key = $item->type ?? '';

            if (! array_key_exists($key, $titles)) {
                $titles[$key] = $item->type;
            }

            $byType[$key][] = $item;
        }

        $groups = [];

        foreach ($byType as $key => $items) {
            $seen = [];
            $unique = [];

            foreach ($items as $item) {
                if ($item->id !== null) {
                    if (isset($seen[$item->id])) {
                        continue;
                    }

                    $seen[$item->id] = true;
                }

                $unique[] = $item;
            }

            usort($unique, fn (CriteriaItem $a, CriteriaItem $b): int => [$a->sort, $a->name] <=> [$b->sort, $b->name]);

            $groups[] = new CriteriaGroup(title: $titles[$key], items: $unique);
        }

        return new self($groups);
    }

    public function isEmpty(): bool
    {
        return $this->groups === [];
    }
}
