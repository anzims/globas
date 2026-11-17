<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class ActivityItem
{
    public function __construct(
        public bool $isMain = false,
        public ?string $name = null,
        public ?string $code = null,
        public ?string $industry = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $kind = Values::map($data['kindOfActivity'] ?? null);
        $industry = $data['industry'] ?? null;

        return new self(
            isMain: (bool) ($data['isMain'] ?? false),
            name: Values::str($kind['name'] ?? null) ?? Values::str($data['name'] ?? null),
            code: Values::str($kind['code'] ?? null) ?? Values::str($data['code'] ?? null),
            industry: is_array($industry)
                ? Values::str($industry['name'] ?? null)
                : Values::str($industry),
        );
    }
}
