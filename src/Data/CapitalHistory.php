<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class CapitalHistory
{
    /**
     * @param  list<CapitalEntry>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['historyShareCapitalList'] ?? null) as $row) {
            $items[] = CapitalEntry::fromArray($row);
        }

        usort($items, fn (CapitalEntry $a, CapitalEntry $b) => $a->date <=> $b->date);

        return new self($items);
    }

    /**
     * Актуальный размер по данным ФНС; если их нет — последняя запись истории.
     */
    public function latest(): ?CapitalEntry
    {
        $fns = array_values(array_filter($this->items, fn (CapitalEntry $item) => $item->isFns()));

        if ($fns !== []) {
            return $fns[array_key_last($fns)];
        }

        return $this->items === [] ? null : $this->items[array_key_last($this->items)];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
