<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Employees
{
    /**
     * @param  list<EmployeeCount>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['employeesNumberList'] ?? null) as $row) {
            $items[] = EmployeeCount::fromArray($row);
        }

        return new self($items);
    }

    /**
     * Самая свежая запись ФНС; если её нет — самая свежая из того, что есть.
     */
    public function latest(): ?EmployeeCount
    {
        $fns = array_values(array_filter($this->items, fn (EmployeeCount $item) => $item->isFns()));
        $pool = $fns !== [] ? $fns : $this->items;

        usort($pool, fn (EmployeeCount $a, EmployeeCount $b) => $a->dataDate <=> $b->dataDate);

        return $pool === [] ? null : $pool[array_key_last($pool)];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
