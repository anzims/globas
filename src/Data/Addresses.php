<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Addresses
{
    /**
     * @param  list<AddressItem>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['addresses'] ?? null) as $row) {
            $items[] = AddressItem::fromArray($row);
        }

        return new self($items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
