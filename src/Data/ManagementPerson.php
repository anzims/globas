<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Запись из истории руководства. Компания-управляющая приходит в том же списке,
 * что и физлица, и отличается только должностью.
 */
final readonly class ManagementPerson
{
    public function __construct(
        public ?string $name = null,
        public ?string $position = null,
        public ?string $taxNumber = null,
        public ?CarbonImmutable $beginDate = null,
        public ?CarbonImmutable $endDate = null,
        public bool $isAccessDenied = false,
        public bool $isCompany = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $position = Values::str($data['managementPosition'] ?? null);

        return new self(
            name: Values::str($data['nameRu'] ?? null) ?? Values::str($data['name'] ?? null),
            position: $position,
            taxNumber: Values::str($data['taxNumber'] ?? null),
            beginDate: Values::date($data['beginDate'] ?? null),
            endDate: Values::date($data['endDate'] ?? null),
            isAccessDenied: (bool) ($data['isAccessDenied'] ?? false),
            isCompany: $position !== null && mb_strtoupper($position) === 'УПРАВЛЯЮЩАЯ КОМПАНИЯ',
        );
    }

    public function isCurrent(): bool
    {
        return $this->endDate === null;
    }
}
