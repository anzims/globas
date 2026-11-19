<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Участие компании в одной СРО.
 *
 * Секция приходит из `CompanySection/GetCompaniesSections`
 * (`sectionKeyList: [GetSRO]`): сама СРО лежит в
 * `sroHeadInfo.sroHeadCompany`, `status` — свободная строка («Включен»,
 * «Исключен», …). Действующим считается только точный «Включен» — так же
 * различает записи эталон lara11.
 */
final readonly class SroMembership
{
    public const ACTIVE_STATUS = 'Включен';

    public const STYLE_ACTIVE = 'text-gray-700';

    public const STYLE_INACTIVE = 'text-gray-500';

    public function __construct(
        public ?string $name = null,
        public ?string $shortName = null,
        public ?string $taxNumber = null,
        public ?string $status = null,
        public ?string $source = null,
        public ?string $number = null,
        public ?CarbonImmutable $registeredAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $head = Values::map($data['sroHeadInfo'] ?? null);
        $company = Values::map($head['sroHeadCompany'] ?? null);

        return new self(
            name: Values::str($company['captionName'] ?? null)
                ?? Values::str($company['shortName'] ?? null)
                ?? Values::str($company['name'] ?? null),
            shortName: Values::str($company['shortName'] ?? null),
            taxNumber: Values::str($company['taxNumber'] ?? null),
            status: Values::str($data['status'] ?? null),
            source: Values::str($data['source'] ?? null),
            number: Values::str($data['numberInSRO'] ?? null),
            registeredAt: Values::date($data['registrationDate'] ?? null),
        );
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE_STATUS;
    }

    /**
     * Класс строки: действующее членство обычным цветом, остальное серым.
     */
    public function style(): string
    {
        return $this->isActive() ? self::STYLE_ACTIVE : self::STYLE_INACTIVE;
    }

    /**
     * Название СРО в кавычках, как в эталоне.
     */
    public function title(): string
    {
        return $this->name === null ? 'СРО не указана' : '«'.$this->name.'»';
    }
}
