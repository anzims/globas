<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Format;
use Anzims\Globas\Support\Values;

/**
 * Исполнительные производства компании.
 *
 * Секция приходит не отдельным эндпоинтом, а из
 * `CompanySection/GetCompaniesSections`: в корне лежит `companiesData`
 * (ключ — companyId), внутри — `enforcementProceedings` с
 * `enforcementProceedingList` и `totalCount`. Если данных нет, ключа
 * `enforcementProceedings` в ответе нет вовсе — это отдельное состояние
 * «данные отсутствуют», не равное «производств нет».
 *
 * Все производные строки и форматирование сумм живут здесь, не в Blade.
 */
final readonly class EnforcementProceedings
{
    public const STYLE_WITH_CASES = 'bg-red-600 text-white';

    public const STYLE_WITHOUT_CASES = 'bg-green-100 text-green-900';

    public const STYLE_NO_DATA = 'text-green-900';

    /**
     * @param  list<EnforcementProceeding>  $items
     */
    public function __construct(
        public array $items = [],
        public bool $hasData = false,
        public ?int $totalCount = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $section = self::section($data);

        if ($section === null) {
            return new self(hasData: false);
        }

        $items = [];

        foreach (Values::rows($section['enforcementProceedingList'] ?? null) as $row) {
            $items[] = EnforcementProceeding::fromArray($row);
        }

        return new self(
            items: $items,
            hasData: true,
            totalCount: Values::int($section['totalCount'] ?? null),
        );
    }

    /**
     * Есть ли в ответе сама секция (а не только отсутствующие производства).
     */
    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function hasCases(): bool
    {
        return $this->activeCount() > 0;
    }

    /**
     * @return list<EnforcementProceeding>
     */
    public function active(): array
    {
        return array_values(array_filter($this->items, fn (EnforcementProceeding $item): bool => $item->isActive()));
    }

    public function activeCount(): int
    {
        return count($this->active());
    }

    /**
     * Сумма непогашенной задолженности по активным производствам.
     */
    public function activeSum(): float
    {
        return $this->sum($this->active());
    }

    /**
     * Сумма по активным производствам взыскания налогов и сборов.
     */
    public function taxSum(): float
    {
        return $this->sum($this->activeBy('isTax'));
    }

    public function arrestCount(): int
    {
        return count($this->activeBy('isArrest'));
    }

    /**
     * Сумма по активным производствам о наложении ареста.
     */
    public function arrestSum(): float
    {
        return $this->sum($this->activeBy('isArrest'));
    }

    public function activeSumText(): string
    {
        return Format::number($this->activeSum());
    }

    public function taxSumText(): ?string
    {
        $sum = $this->taxSum();

        return $sum > 0 ? Format::number($sum) : null;
    }

    public function arrestSumText(): ?string
    {
        $sum = $this->arrestSum();

        return $sum > 0 ? Format::number($sum) : null;
    }

    /**
     * Строка сводки как в эталоне lara11; три состояния: дела есть, дел нет,
     * данных нет.
     */
    public function line(): string
    {
        if (! $this->hasData) {
            return 'Данные об исполнительных производствах отсутствуют';
        }

        if (! $this->hasCases()) {
            return 'Исполнительные производства отсутствуют';
        }

        $sum = $this->activeSum();

        $line = 'Текущих исполнительных производств: '.$this->activeCount()
            .($sum > 0 ? ' на сумму '.Format::number($sum).' р.' : '.');

        if (($tax = $this->taxSumText()) !== null) {
            $line .= ' Из них по налогам и сборам '.$tax.' р.';
        }

        if ($this->arrestCount() > 0) {
            $line .= ' Дел, связанных с наложением ареста '.$this->arrestCount()
                .(($arrest = $this->arrestSumText()) !== null ? ' на сумму '.$arrest.' р.' : '.');
        }

        return $line;
    }

    /**
     * Классы плашки: дела есть — красная, дел нет — зелёная,
     * данных нет — серый текст.
     */
    public function style(): string
    {
        if (! $this->hasData) {
            return self::STYLE_NO_DATA;
        }

        return $this->hasCases() ? self::STYLE_WITH_CASES : self::STYLE_WITHOUT_CASES;
    }

    /**
     * Секция внутри ответа `GetCompaniesSections`; поддерживается и прямой
     * ответ секцией, если API когда-нибудь отдаст её отдельно.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function section(array $data): ?array
    {
        if (is_array($data['enforcementProceedingList'] ?? null)) {
            return $data;
        }

        $companies = $data['companiesData'] ?? null;

        if (! is_array($companies) || $companies === []) {
            return null;
        }

        $company = reset($companies);

        if (! is_array($company) || ! is_array($company['enforcementProceedings'] ?? null)) {
            return null;
        }

        return $company['enforcementProceedings'];
    }

    /**
     * @return list<EnforcementProceeding>
     */
    private function activeBy(string $method): array
    {
        return array_values(array_filter(
            $this->active(),
            fn (EnforcementProceeding $item): bool => $item->{$method}(),
        ));
    }

    /**
     * @param  list<EnforcementProceeding>  $items
     */
    private function sum(array $items): float
    {
        $sum = 0.0;

        foreach ($items as $item) {
            $sum += $item->outstandingDebt ?? 0.0;
        }

        return $sum;
    }
}
