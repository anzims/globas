<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class BalanceSheets
{
    /**
     * @param  list<BalanceSheetEntry>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['balanceSheetList'] ?? null) as $row) {
            $items[] = BalanceSheetEntry::fromArray($row);
        }

        usort($items, fn (BalanceSheetEntry $a, BalanceSheetEntry $b) => $a->date <=> $b->date);

        return new self($items);
    }

    public function latest(): ?BalanceSheetEntry
    {
        return $this->items === [] ? null : $this->items[array_key_last($this->items)];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
