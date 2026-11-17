<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Founders
{
    /**
     * @param  list<FounderEntry>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        $lists = [
            'naturalPersonList' => 'person',
            'companyList' => 'company',
            'legalEntityList' => 'company',
        ];

        foreach ($lists as $key => $type) {
            foreach (Values::rows($data[$key] ?? null) as $row) {
                $items[] = FounderEntry::fromArray($row, $type);
            }
        }

        // Архивная выгрузка ЕГРЮЛ: тип определяется по наличию фамилии.
        if ($items === []) {
            foreach (Values::rows($data['shareholderUnifiedStateRegisterList'] ?? null) as $row) {
                $type = ($row['lastNameRu'] ?? null) !== null ? 'person' : 'company';
                $items[] = FounderEntry::fromArray($row, $type);
            }
        }

        return new self($items);
    }

    /**
     * @return list<FounderEntry>
     */
    public function current(): array
    {
        return array_values(array_filter($this->items, fn (FounderEntry $entry) => $entry->isCurrent()));
    }

    /**
     * @return list<FounderEntry>
     */
    public function archive(): array
    {
        return array_values(array_filter($this->items, fn (FounderEntry $entry) => ! $entry->isCurrent()));
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
