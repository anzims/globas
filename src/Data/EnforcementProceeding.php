<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Одно исполнительное производство.
 *
 * `status` — свободная строка: «Активно», «Завершено 12.11.2026»,
 * «Невозможно взыскать с …». Активное производство — только точное
 * «Активно»; машинное `resultKey` используется как подстраховка.
 * Сумма непогашенной задолженности (`amountOfOutstandingDebt`) приходит
 * лишь у активных, у завершённых есть только `amountOfDebt`.
 */
final readonly class EnforcementProceeding
{
    public const SUBJECT_TAX = 'Взыскание налогов и сборов, включая пени';

    public const SUBJECT_ARREST = 'Наложение ареста';

    public function __construct(
        public ?string $number = null,
        public ?string $status = null,
        public ?string $resultKey = null,
        public ?string $subject = null,
        public ?string $subjectGroupKey = null,
        public ?float $debt = null,
        public ?float $outstandingDebt = null,
        public ?string $bailiffDepartment = null,
        public ?CarbonImmutable $createdAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            number: Values::str($data['number'] ?? null),
            status: Values::str($data['status'] ?? null),
            resultKey: Values::str($data['resultKey'] ?? null),
            subject: Values::str($data['subjectOfEnforcement'] ?? null),
            subjectGroupKey: Values::str($data['subjectOfEnforcementGroupKey'] ?? null),
            debt: self::amount($data['amountOfDebt'] ?? null),
            outstandingDebt: self::amount($data['amountOfOutstandingDebt'] ?? null),
            bailiffDepartment: Values::str($data['baliffDepartmentName'] ?? null),
            createdAt: Values::date($data['createDate'] ?? null),
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'Активно' || $this->resultKey === 'Active';
    }

    public function isTax(): bool
    {
        return $this->subject === self::SUBJECT_TAX;
    }

    public function isArrest(): bool
    {
        return $this->subject === self::SUBJECT_ARREST;
    }

    private static function amount(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
