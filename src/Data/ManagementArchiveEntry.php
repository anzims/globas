<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class ManagementArchiveEntry
{
    public function __construct(
        public ?CarbonImmutable $date = null,
        public ?string $name = null,
        public ?string $position = null,
        public bool $isCompany = false,
        public ?bool $isMain = null,
        public ?CarbonImmutable $beginDate = null,
        public ?CarbonImmutable $endDate = null,
        public ?string $taxNumber = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, string $type): self
    {
        $lastName = Values::str($data['lastNameRu'] ?? null);
        $first = Values::str($data['firstNameRu'] ?? null);
        $patronymic = Values::str($data['patronymicRu'] ?? null);
        $personName = trim(implode(' ', array_filter([$lastName, $first, $patronymic])));

        $position = $data['managementPosition'] ?? null;
        if (is_array($position)) {
            $group = $position['managementPositionGroup'] ?? null;
            $position = Values::str($position['name'] ?? null)
                ?? (is_array($group) ? Values::str($group['name'] ?? null) : Values::str($group));
        } else {
            $position = Values::str($position);
        }

        $begin = Values::date($data['beginDate'] ?? null) ?? Values::date($data['appointmentDate'] ?? null);
        $end = Values::date($data['endDate'] ?? null);

        return new self(
            date: $end ?? $begin ?? Values::date($data['changeDate'] ?? null),
            name: $type === 'person'
                ? ($personName !== '' ? $personName : Values::str($data['nameRu'] ?? null) ?? Values::str($data['name'] ?? null))
                : Values::str($data['nameRu'] ?? null) ?? Values::str($data['name'] ?? null),
            position: $position,
            isCompany: $type === 'company',
            isMain: isset($data['isMain']) ? (bool) $data['isMain'] : null,
            beginDate: $begin,
            endDate: $end,
            taxNumber: Values::str($data['taxNumber'] ?? null),
        );
    }
}
