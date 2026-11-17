<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Компания в том виде, в каком её возвращает поиск: идентификаторы и названия.
 */
final readonly class CompanyIdentity
{
    public function __construct(
        public string $companyId,
        public ?string $name = null,
        public ?string $captionName = null,
        public ?string $legalForm = null,
        public ?string $taxNumber = null,
        public ?string $registrationNumber = null,
        public ?string $statisticalNumber = null,
        public ?string $taxRegistrationReasonCode = null,
        public ?string $country = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            companyId: Values::str($data['companyId'] ?? null) ?? '',
            name: Values::str($data['companyName'] ?? null) ?? Values::str($data['name'] ?? null),
            captionName: Values::str($data['captionName'] ?? null),
            legalForm: Values::str($data['legalForm'] ?? null),
            taxNumber: Values::str($data['taxNumber'] ?? null),
            registrationNumber: Values::str($data['registrationNumber'] ?? null),
            statisticalNumber: Values::str($data['statisticalNumber'] ?? null),
            taxRegistrationReasonCode: Values::str($data['taxRegistrationReasonCode'] ?? null),
            country: Values::str($data['country'] ?? null),
        );
    }
}
