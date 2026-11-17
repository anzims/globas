<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class AddressItem
{
    public function __construct(
        public ?string $postCode = null,
        public ?string $region = null,
        public ?string $city = null,
        public ?string $street = null,
        public ?string $addressType = null,
        public ?CarbonImmutable $updateDate = null,
        public ?string $falseAddressReason = null,
        public ?string $falseAddressGrn = null,
        public ?CarbonImmutable $falseAddressDate = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $region = $data['region'] ?? null;

        return new self(
            postCode: Values::str($data['postCode'] ?? null),
            region: is_array($region) ? Values::str($region['name'] ?? null) : Values::str($region),
            city: Values::str($data['city'] ?? null),
            street: Values::str($data['street'] ?? null),
            addressType: Values::str($data['addressType'] ?? null),
            updateDate: Values::date($data['addressUpdateDate'] ?? null),
            falseAddressReason: Values::str($data['falseAddressReason'] ?? null),
            falseAddressGrn: Values::str($data['falseAddressGRN'] ?? null),
            falseAddressDate: Values::date($data['falseAddressDate'] ?? null),
        );
    }
}
