<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Одна лицензия компании.
 *
 * У бессрочных лицензий ключа `endDate` в ответе нет вовсе — это не ошибка,
 * а признак бессрочности. `licenseAreaList` может отсутствовать целиком,
 * `issuingAuthority` объявлен в схеме, но на живых данных не приходил.
 * Номера ЕРУЛ и дополнения приходят пустыми строками — пустое значение
 * хранится как null.
 */
final readonly class License
{
    public const STATUS_ACTIVE = 'Действующая';

    public const STATUS_KEY_ACTIVE = 'Active';

    /**
     * @param  list<string>  $areas
     */
    public function __construct(
        public ?string $number = null,
        public ?string $numberErul = null,
        public ?string $numberDop = null,
        public ?CarbonImmutable $beginDate = null,
        public ?CarbonImmutable $endDate = null,
        public ?string $status = null,
        public ?string $statusKey = null,
        public ?string $industry = null,
        public ?string $industryCode = null,
        public array $areas = [],
        public ?string $issuingAuthority = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $industry = Values::map($data['licenseIndustry'] ?? null);

        return new self(
            number: Values::str($data['number'] ?? null),
            numberErul: Values::str($data['numberERUL'] ?? null),
            numberDop: Values::str($data['numberDop'] ?? null),
            beginDate: Values::date($data['beginDate'] ?? null),
            endDate: Values::date($data['endDate'] ?? null),
            status: Values::str($data['status'] ?? null),
            statusKey: Values::str($data['statusKey'] ?? null),
            industry: Values::str($industry['name'] ?? null),
            industryCode: Values::str($industry['code'] ?? null),
            areas: self::areas($data['licenseAreaList'] ?? null),
            issuingAuthority: self::authority($data['issuingAuthority'] ?? null),
        );
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            || $this->statusKey === self::STATUS_KEY_ACTIVE;
    }

    /**
     * Бессрочная лицензия: API не отдаёт `endDate` вовсе.
     */
    public function isIndefinite(): bool
    {
        return $this->endDate === null;
    }

    public function title(): string
    {
        return $this->number === null ? 'Номер не указан' : '№ '.$this->number;
    }

    /**
     * Срок действия строкой: «с 27.02.2026, бессрочно» или
     * «с 01.01.2016 по 01.09.2023».
     */
    public function period(): ?string
    {
        if ($this->beginDate === null && $this->endDate === null) {
            return null;
        }

        $line = $this->beginDate !== null ? 'с '.$this->beginDate->format('d.m.Y') : '';

        return $this->endDate !== null
            ? trim($line.' по '.$this->endDate->format('d.m.Y'))
            : trim($line.', бессрочно');
    }

    /**
     * @return list<string>
     */
    private static function areas(mixed $value): array
    {
        $areas = [];

        foreach (Values::rows($value) as $row) {
            $line = implode(' — ', array_filter([
                Values::str($row['licenseAreaData'] ?? null),
                Values::str($row['licenseAreaWork'] ?? null),
            ], static fn (?string $part): bool => $part !== null && $part !== ''));

            if ($line !== '') {
                $areas[] = $line;
            }
        }

        return $areas;
    }

    /**
     * Лицензирующий орган в схеме — строка; на случай объекта берём name.
     */
    private static function authority(mixed $value): ?string
    {
        if (is_array($value)) {
            return Values::str($value['name'] ?? null);
        }

        return Values::str($value);
    }
}
