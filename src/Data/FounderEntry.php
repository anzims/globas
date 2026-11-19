<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Format;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Учредитель из ShareholdersByCredinform.
 *
 * Три вида: физлицо, юрлицо и «прочие» — сводная запись группы без имён
 * (эталон lara11: type = 'person' | 'company' | 'other'). Неизвестный тип
 * сводится к «прочим»: у такой записи нет ИНН-ссылки и нормализации имени,
 * поэтому показать лишнее она не может.
 */
final readonly class FounderEntry
{
    public const PERSON = 'person';

    public const COMPANY = 'company';

    public const OTHER = 'other';

    public function __construct(
        public string $type = self::PERSON,
        public ?string $name = null,
        public ?string $share = null,
        public ?CarbonImmutable $shareSince = null,
        public ?CarbonImmutable $beginDate = null,
        public ?CarbonImmutable $endDate = null,
        public ?string $taxNumber = null,
        public ?string $countryCode = null,
        public ?CarbonImmutable $dateOfBirth = null,
        public ?string $nationality = null,
        public bool $isAccessDenied = false,
        public ?int $count = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, ?string $type = null): self
    {
        $type = self::normalizeType($type);

        $lastName = Values::str($data['lastNameRu'] ?? null);
        $first = Values::str($data['firstNameRu'] ?? null);
        $patronymic = Values::str($data['patronymicRu'] ?? null);

        $personName = trim(implode(' ', array_filter([$lastName, $first, $patronymic])));

        $country = $data['country'] ?? null;

        return new self(
            type: $type,
            name: match (true) {
                $type === self::PERSON => $personName !== '' ? $personName : Values::str($data['name'] ?? null),
                // «Прочие» приходят сводной строкой: вместо имени — описание группы.
                $type === self::OTHER => Values::str($data['description'] ?? null) ?? Values::str($data['name'] ?? null),
                default => Values::str($data['name'] ?? null),
            },
            share: Values::str($data['share'] ?? null),
            // У ЮЛ дата доли приходит как sharePercentDateAsOf, у ФЛ — sharePercentDateFrom.
            shareSince: Values::date($data['sharePercentDateFrom'] ?? null)
                ?? Values::date($data['sharePercentDateAsOf'] ?? null),
            beginDate: Values::date($data['beginDate'] ?? null),
            endDate: Values::date($data['endDate'] ?? null),
            taxNumber: Values::str($data['taxNumber'] ?? null),
            countryCode: is_array($country) ? Values::str($country['code'] ?? null) : Values::str($country),
            dateOfBirth: Values::date($data['dateOfBirth'] ?? null),
            nationality: Values::str($data['nationality'] ?? null),
            isAccessDenied: (bool) ($data['isAccessDenied'] ?? false),
            count: Values::int($data['count'] ?? null),
        );
    }

    public function isPerson(): bool
    {
        return $this->type === self::PERSON;
    }

    public function isCompany(): bool
    {
        return $this->type === self::COMPANY;
    }

    public function isOther(): bool
    {
        return $this->type === self::OTHER;
    }

    public function isCurrent(): bool
    {
        return $this->endDate === null;
    }

    /**
     * У ФЛ признак — гражданство, у ЮЛ — страна регистрации.
     */
    public function isNonResident(): bool
    {
        $code = $this->isPerson() ? $this->nationality : $this->countryCode;

        return $code !== null && mb_strtoupper(trim($code)) !== 'RU';
    }

    /**
     * Период доли: «с 31.01.2019», у архивной записи — «с … по …».
     */
    public function period(): ?string
    {
        return Format::period($this->shareSince ?? $this->beginDate, $this->endDate);
    }

    /**
     * Подпись «прочих»: описание группы плюс количество, если оно известно.
     * Для ФЛ и ЮЛ возвращает имя как есть — его форматируют шаблоны.
     */
    public function label(): ?string
    {
        if (! $this->isOther() || $this->count === null || $this->count < 2) {
            return $this->name;
        }

        return $this->name === null ? null : $this->name.' ('.$this->count.')';
    }

    private static function normalizeType(?string $type): string
    {
        return match ($type) {
            self::PERSON, self::COMPANY, self::OTHER => $type,
            default => self::OTHER,
        };
    }
}
