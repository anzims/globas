<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Activities
{
    /**
     * @param  list<ActivityItem>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['kindOfActivityList'] ?? null) as $row) {
            $items[] = ActivityItem::fromArray($row);
        }

        return new self($items);
    }

    public function main(): ?ActivityItem
    {
        foreach ($this->items as $item) {
            if ($item->isMain) {
                return $item;
            }
        }

        return $this->items[0] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
