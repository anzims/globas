<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Management
{
    /**
     * @param  list<ManagementPerson>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['managementList'] ?? null) as $row) {
            $items[] = ManagementPerson::fromArray($row);
        }

        return new self($items);
    }

    /**
     * Действующее руководство: у записи нет даты окончания полномочий.
     *
     * @return list<ManagementPerson>
     */
    public function current(): array
    {
        return array_values(array_filter($this->items, fn (ManagementPerson $person) => $person->isCurrent()));
    }

    /**
     * Архив назначений.
     *
     * @return list<ManagementPerson>
     */
    public function archive(): array
    {
        return array_values(array_filter($this->items, fn (ManagementPerson $person) => ! $person->isCurrent()));
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
