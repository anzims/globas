<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\LegalForm;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Секция BasicInformation: реквизиты и статус компании.
 */
final readonly class BasicInformation
{
    public function __construct(
        public ?string $shortName = null,
        public ?string $name = null,
        public ?string $captionName = null,
        public ?string $status = null,
        public ?string $legalForm = null,
        public ?string $registrationNumber = null,
        public ?string $taxNumber = null,
        public ?string $taxRegistrationReasonCode = null,
        public ?string $statisticalNumber = null,
        public ?CarbonImmutable $foundationDate = null,
        public ?CarbonImmutable $statusDate = null,
        public ?CarbonImmutable $liquidationDate = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $status = $data['status'] ?? null;

        return new self(
            shortName: Values::str($data['shortName'] ?? null),
            name: Values::str($data['name'] ?? null),
            captionName: Values::str($data['captionName'] ?? null),
            status: is_array($status)
                ? Values::str($status['name'] ?? null)
                : Values::str($status),
            legalForm: Values::str($data['legalForm'] ?? null),
            registrationNumber: Values::str($data['registrationNumber'] ?? null),
            taxNumber: Values::str($data['taxNumber'] ?? null),
            taxRegistrationReasonCode: Values::str($data['taxRegistrationReasonCode'] ?? null),
            statisticalNumber: Values::str($data['statisticalNumber'] ?? null),
            foundationDate: Values::date(Values::map($data['foundationDateFloat'] ?? null)['date'] ?? null),
            statusDate: Values::date(Values::map($data['statusDateFloat'] ?? null)['date'] ?? null),
            liquidationDate: Values::date(Values::map($data['liquidationDateFloat'] ?? null)['date'] ?? null),
        );
    }

    /**
     * ИП приходит в legalForm полной формой «Индивидуальный предприниматель».
     */
    public function isIndividualEntrepreneur(): bool
    {
        return LegalForm::isEntrepreneur($this->legalForm);
    }
}
