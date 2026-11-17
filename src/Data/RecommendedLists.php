<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class RecommendedLists
{
    /**
     * @param  list<RecommendedList>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['listOfRecommendedLists'] ?? null) as $row) {
            $items[] = RecommendedList::fromArray($row);
        }

        usort($items, fn (RecommendedList $a, RecommendedList $b) => $a->severity() <=> $b->severity());

        return new self($items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
