<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Аффилированные компании — прямой эндпоинт `AffiliatedCompanies`.
 *
 * `data` — объект из пяти nullable-групп (пустые группы отсутствуют).
 * Пагинации и счётчиков в корне нет; у холдинга ответ доходит до 1,8 МБ,
 * поэтому показываем сводку и первые записи каждой группы.
 *
 * `affiliationTypes` нужно передавать явно: `null` возвращает 200 и пустоту,
 * хотя схема обещает «по умолчанию все».
 */
final readonly class AffiliatedCompanies
{
    /**
     * Типы связи для тела запроса. Без явного списка API отдаёт пустой ответ.
     */
    public const AFFILIATION_TYPES = [
        'ByManagementOrShareholdersNaturalPersons',
        'ByLiquidatorOrBankruptcyAdministrator',
        'UnderAdministrationOfTheCompany',
        'ByManagingLegalPersons',
        'ByShareholdersLegalPersons',
    ];

    /**
     * Ключ ответа => [ключ группы, подпись].
     */
    private const GROUPS = [
        'affToManagersSharesByNaturalPersonsList' => ['natural_persons', 'Физлица'],
        'affToManagingCompanyList' => ['managing', 'Управляющие компании'],
        'affToShareholdersLegalPersonsList' => ['legal_shareholders', 'Участники-юрлица'],
        'affToLiquidatorOrBankruptcyAdminList' => ['liquidator', 'Ликвидаторы и арбитражные управляющие'],
        'affUnderAdministrationList' => ['administration', 'Под управлением компании'],
    ];

    /**
     * @param  list<AffiliatedGroup>  $groups
     */
    public function __construct(
        public array $groups = [],
        public bool $hasData = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        if ($data === []) {
            return new self;
        }

        $groups = [];

        foreach (self::GROUPS as $responseKey => [$key, $label]) {
            $items = [];

            foreach (Values::rows($data[$responseKey] ?? null) as $row) {
                $items[] = AffiliatedCompany::fromArray($row);
            }

            if ($items !== []) {
                $groups[] = new AffiliatedGroup($key, $label, $items);
            }
        }

        return new self(groups: $groups, hasData: true);
    }

    /**
     * @return list<AffiliatedCompany>
     */
    public function all(): array
    {
        $items = [];

        foreach ($this->groups as $group) {
            $items = array_merge($items, $group->items);
        }

        return $items;
    }

    public function totalCount(): int
    {
        return count($this->all());
    }

    public function activeCount(): int
    {
        return count(array_filter(
            $this->all(),
            static fn (AffiliatedCompany $company): bool => $company->isActive,
        ));
    }

    public function ceasedCount(): int
    {
        return $this->totalCount() - $this->activeCount();
    }

    /**
     * Строка сводки; три состояния: записи есть, записей нет, данных нет.
     */
    public function line(): string
    {
        if (! $this->hasData) {
            return 'Данные об аффилированных компаниях отсутствуют';
        }

        if ($this->totalCount() === 0) {
            return 'Аффилированные компании не найдены';
        }

        return 'Аффилированные: '.$this->totalCount()
            .' — действующих '.$this->activeCount()
            .', прекративших '.$this->ceasedCount();
    }

    /**
     * Разбивка по группам одной строкой; null — если групп нет.
     */
    public function groupsLine(): ?string
    {
        $parts = [];

        foreach ($this->groups as $group) {
            $parts[] = $group->label.' — '.$group->count();
        }

        return $parts === [] ? null : implode('; ', $parts);
    }
}
