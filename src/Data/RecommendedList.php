<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class RecommendedList
{
    /**
     * @param  list<RecommendedField>  $fields
     */
    public function __construct(
        public ?string $typeKey = null,
        public ?string $name = null,
        public ?string $description = null,
        public array $fields = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $fields = [];

        foreach (Values::rows($data['rowList'] ?? null) as $row) {
            foreach (Values::rows($row['fieldList'] ?? null) as $field) {
                $fields[] = RecommendedField::fromArray($field);
            }
        }

        return new self(
            typeKey: Values::str($data['typeListKey'] ?? null),
            name: Values::str($data['listName'] ?? null),
            description: Values::str($data['listDescription'] ?? null),
            fields: $fields,
        );
    }

    /**
     * Цвет бейджа для satura: чем хуже список, тем тревожнее цвет.
     */
    public function color(): string
    {
        return match ($this->typeKey) {
            'Sanctions' => 'orange',
            'Negative' => 'red',
            'ForReference' => 'blue',
            'Positive' => 'green',
            default => 'neutral',
        };
    }

    public function severity(): int
    {
        return match ($this->typeKey) {
            'Sanctions' => 1,
            'Negative' => 2,
            'ForReference' => 3,
            'Positive' => 4,
            default => 100000,
        };
    }
}
