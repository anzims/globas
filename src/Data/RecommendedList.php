<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class RecommendedList
{
    /**
     * @param  list<RecommendedField>  $fields  все поля строк (плоский список)
     * @param  list<RecommendedListRow>  $rows
     */
    public function __construct(
        public ?string $typeKey = null,
        public ?string $name = null,
        public ?string $description = null,
        public array $fields = [],
        public array $rows = [],
        public ?string $style = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $fields = [];
        $rows = [];

        foreach (Values::rows($data['rowList'] ?? null) as $row) {
            $parsed = RecommendedListRow::fromArray($row);

            if ($parsed->fields !== []) {
                $rows[] = $parsed;
                array_push($fields, ...$parsed->fields);
            }
        }

        $style = match (Values::str($data['typeListKey'] ?? null)) {
            'Positive' => 'text-green-600',
            'ForReference' => 'text-blue-600',
            'Negative' => 'text-red-600',
            'Sanctions' => 'text-orange-800',
            default => null,
        };

        return new self(
            typeKey: Values::str($data['typeListKey'] ?? null),
            name: Values::str($data['listName'] ?? null),
            description: Values::str($data['listDescription'] ?? null),
            fields: $fields,
            rows: $rows,
            style: $style,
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
