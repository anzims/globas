<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class RecommendedListRow
{
    /**
     * @param  list<RecommendedField>  $fields
     */
    public function __construct(public array $fields = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $fields = [];

        foreach (Values::rows($data['fieldList'] ?? null) as $field) {
            $fields[] = RecommendedField::fromArray($field);
        }

        return new self($fields);
    }
}
