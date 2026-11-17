<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class CriteriaItem
{
    public function __construct(
        public ?string $name = null,
        public ?string $comment = null,
        public bool $detected = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: Values::str($data['name'] ?? null) ?? Values::str($data['title'] ?? null),
            comment: Values::str($data['comment'] ?? null),
            detected: (bool) ($data['detected'] ?? $data['isDetected'] ?? false),
        );
    }
}
