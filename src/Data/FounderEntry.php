<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class FounderEntry
{
    public function __construct(
        public string $type = 'person',
        public ?string $name = null,
        public ?string $share = null,
        public ?CarbonImmutable $shareSince = null,
        public ?CarbonImmutable $beginDate = null,
        public ?CarbonImmutable $endDate = null,
        public ?string $taxNumber = null,
        public ?string $countryCode = null,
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

        $country = $data['country'] ?? null;

        return new self(
            type: $type,
            name: $type === 'person'
                ? ($personName !== '' ? $personName : Values::str($data['name'] ?? null))
                : Values::str($data['name'] ?? null),
            share: Values::str($data['share'] ?? null),
            shareSince: Values::date($data['sharePercentDateFrom'] ?? null),
            beginDate: Values::date($data['beginDate'] ?? null),
            endDate: Values::date($data['endDate'] ?? null),
            taxNumber: Values::str($data['taxNumber'] ?? null),
            countryCode: is_array($country) ? Values::str($country['code'] ?? null) : Values::str($country),
        );
    }

    public function isCurrent(): bool
    {
        return $this->endDate === null;
    }
}
