<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\CriteriaCatalogue;
use Anzims\Globas\Support\Values;

final readonly class CriteriaItem
{
    public function __construct(
        public ?string $name = null,
        public ?string $comment = null,
        public bool $detected = false,
        public ?string $type = null,
        public ?string $id = null,
        public ?string $commentLine = null,
        public string $style = '',
        public int $sort = CriteriaCatalogue::UNKNOWN_SORT,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $id = Values::str($data['id'] ?? null);
        $comment = Values::str($data['comment'] ?? null);
        $catalogue = CriteriaCatalogue::for($id ?? '', $comment);

        return new self(
            name: Values::str($data['name'] ?? null) ?? Values::str($data['title'] ?? null),
            comment: $comment,
            detected: (bool) ($data['detected'] ?? $data['isDetected'] ?? false),
            type: Values::str($data['criteriaTypeDescription'] ?? null),
            id: $id,
            commentLine: $catalogue['commentLine'] !== '' ? $catalogue['commentLine'] : null,
            style: $catalogue['style'],
            sort: $catalogue['sort'],
        );
    }
}
