<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Format;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Налоговый режим по открытым данным ФНС
 * (`CompanyInformation/FederalTaxServiceOpenData`).
 *
 * Специальный режим лежит только в `specialTaxRegimeList[]`: `dataDate` плюс
 * `taxRegimeList[].name` готовым текстом. Режимов может быть два одновременно
 * (УСН и ПСН), список не отсортирован — текущий срез выбирается по
 * максимальной `dataDate`. Отсутствие ключа `specialTaxRegimeList` означает
 * ОСНО: отдельного признака в ответе нет, это вывод из отсутствия спецрежима.
 *
 * Остальные ряды (ССЧ, доходы/расходы, налоги и взносы) сохранены в DTO
 * сырыми: отдельного блока для них пока нет.
 */
final readonly class TaxRegime
{
    public const LINE_NO_DATA = 'Данные ФНС отсутствуют';

    public const LINE_OSNO = 'ОСНО (по данным ФНС)';

    /**
     * @param  list<string>  $regimes
     * @param  list<array<string, mixed>>  $employees
     * @param  list<array<string, mixed>>  $incomeExpenditure
     * @param  list<array<string, mixed>>  $taxes
     */
    public function __construct(
        public array $regimes = [],
        public ?CarbonImmutable $dataDate = null,
        public bool $hasData = false,
        public array $employees = [],
        public array $incomeExpenditure = [],
        public array $taxes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        if ($data === []) {
            return new self;
        }

        [$regimes, $dataDate] = self::latestRegimes($data['specialTaxRegimeList'] ?? null);

        return new self(
            regimes: $regimes,
            dataDate: $dataDate,
            hasData: true,
            employees: Values::rows($data['employeesCountList'] ?? null),
            incomeExpenditure: Values::rows($data['totalIncomeAndExpenditureList'] ?? null),
            taxes: Values::rows($data['totalTaxesFeesAndInsurancePaymentsList'] ?? null),
        );
    }

    /**
     * Есть ли спецрежим; false при ОСНО и при отсутствии данных.
     */
    public function hasSpecialRegime(): bool
    {
        return $this->regimes !== [];
    }

    /**
     * Строка для главной: срез спецрежимов с датой либо ОСНО.
     */
    public function line(): string
    {
        if (! $this->hasData) {
            return self::LINE_NO_DATA;
        }

        if (! $this->hasSpecialRegime()) {
            return self::LINE_OSNO;
        }

        $line = implode(' + ', $this->regimes);

        if ($this->dataDate !== null) {
            $line .= ' (на '.Format::date($this->dataDate).')';
        }

        return $line;
    }

    /**
     * Текущий срез: имена режимов с максимальной dataDate.
     *
     * @return array{0: list<string>, 1: ?CarbonImmutable}
     */
    private static function latestRegimes(mixed $value): array
    {
        $latest = null;
        $names = [];

        foreach (Values::rows($value) as $row) {
            $date = Values::date($row['dataDate'] ?? null);

            if ($date === null) {
                continue;
            }

            $rowNames = self::names($row['taxRegimeList'] ?? null);

            if ($latest === null || $date->greaterThan($latest)) {
                $latest = $date;
                $names = $rowNames;

                continue;
            }

            if ($date->equalTo($latest)) {
                $names = array_merge($names, $rowNames);
            }
        }

        return [array_values(array_unique($names)), $latest];
    }

    /**
     * @return list<string>
     */
    private static function names(mixed $value): array
    {
        $names = [];

        foreach (Values::rows($value) as $row) {
            $name = Values::str($row['name'] ?? null);

            if ($name !== null) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
