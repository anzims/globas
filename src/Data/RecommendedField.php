<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class RecommendedField
{
    public function __construct(
        public ?string $name = null,
        public ?string $value = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: Values::str($data['fieldName'] ?? null),
            value: Values::str($data['fieldValue'] ?? null),
        );
    }
}
