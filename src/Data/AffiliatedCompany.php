<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Одна аффилированная компания: полная карточка `BaseCompany` плюс причины
 * связи. Статус показываем по `status.name`, цвет — по `status.isActive`:
 * кодов статуса слишком много, чтобы красить по ним.
 */
final readonly class AffiliatedCompany
{
    public const STYLE_ACTIVE = 'text-gray-700';

    public const STYLE_INACTIVE = 'text-gray-500';

    /**
     * @param  list<AffiliationReason>  $reasons
     */
    public function __construct(
        public ?string $companyId = null,
        public ?string $name = null,
        public ?string $taxNumber = null,
        public ?string $registrationNumber = null,
        public ?string $statisticalNumber = null,
        public ?string $legalForm = null,
        public ?string $status = null,
        public bool $isActive = false,
        public ?string $country = null,
        public ?CarbonImmutable $foundationDate = null,
        public ?CarbonImmutable $liquidationDate = null,
        public array $reasons = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $status = Values::map($data['status'] ?? null);
        $legalForm = Values::map($data['legalForm'] ?? null);

        return new self(
            companyId: Values::str($data['companyId'] ?? null),
            name: Values::str($data['captionName'] ?? null)
                ?? Values::str($data['name'] ?? null)
                ?? Values::str($data['shortName'] ?? null),
            taxNumber: Values::str($data['taxNumber'] ?? null),
            registrationNumber: Values::str($data['registrationNumber'] ?? null),
            statisticalNumber: Values::str($data['statisticalNumber'] ?? null),
            legalForm: Values::str($legalForm['shortName'] ?? null) ?? Values::str($legalForm['name'] ?? null),
            status: Values::str($status['name'] ?? null),
            isActive: (bool) ($status['isActive'] ?? false),
            country: self::country($data['country'] ?? null),
            foundationDate: Values::date(Values::map($data['foundationDateFloat'] ?? null)['date'] ?? null),
            liquidationDate: Values::date(Values::map($data['liquidationDateFloat'] ?? null)['date'] ?? null),
            reasons: self::reasons($data),
        );
    }

    public function style(): string
    {
        return $this->isActive ? self::STYLE_ACTIVE : self::STYLE_INACTIVE;
    }

    /**
     * Причины одной строкой: «Иванов Иван (100 %); ООО «Пример»».
     */
    public function reasonsText(): ?string
    {
        $labels = [];

        foreach ($this->reasons as $reason) {
            $label = $reason->label();

            if ($label !== null) {
                $labels[] = $label;
            }
        }

        return $labels === [] ? null : implode('; ', $labels);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<AffiliationReason>
     */
    private static function reasons(array $data): array
    {
        $reasons = [];

        foreach (Values::rows($data['affiliatedNaturalPersonList'] ?? null) as $row) {
            $reasons[] = AffiliationReason::fromArray($row, AffiliationReason::KIND_PERSON);
        }

        foreach (Values::rows($data['affiliatedCompanyList'] ?? null) as $row) {
            $reasons[] = AffiliationReason::fromArray($row, AffiliationReason::KIND_COMPANY);
        }

        foreach (Values::rows($data['affiliatedLegalEntityList'] ?? null) as $row) {
            $reasons[] = AffiliationReason::fromArray($row, AffiliationReason::KIND_LEGAL_ENTITY);
        }

        return $reasons;
    }

    private static function country(mixed $value): ?string
    {
        if (is_array($value)) {
            return Values::str($value['name'] ?? null) ?? Values::str($value['code'] ?? null);
        }

        return Values::str($value);
    }
}
