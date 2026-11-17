<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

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
}
