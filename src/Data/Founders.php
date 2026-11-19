<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Founders
{
    /**
     * Слова, по которым строку ЕГРЮЛ считаем названием организации, а не ФИО.
     */
    private const LEGAL_FORM_WORDS = [
        'ООО', 'ОАО', 'ЗАО', 'ПАО', 'НАО', 'АО', 'ИП', 'ТОО',
        'ФГУП', 'ГУП', 'МУП', 'АНО', 'НКО', 'ПК', 'ТСЖ',
        'ОБЩЕСТВО', 'АКЦИОНЕРНОЕ', 'ТОВАРИЩЕСТВО', 'ПРЕДПРИЯТИЕ',
        'ФОНД', 'КОМПАНИЯ', 'ЛИМИТЕД', 'LTD', 'INC', 'LLC', 'GMBH',
    ];

    /**
     * @param  list<FounderEntry>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        $lists = [
            'naturalPersonList' => FounderEntry::PERSON,
            'companyList' => FounderEntry::COMPANY,
            'legalEntityList' => FounderEntry::COMPANY,
        ];

        foreach ($lists as $key => $type) {
            foreach (Values::rows($data[$key] ?? null) as $row) {
                $items[] = FounderEntry::fromArray($row, $type);
            }
        }

        // Сводная запись «прочие учредители»: список приходит без имён,
        // только описание группы, количество и доля. Это всегда отдельный
        // тип, даже если в описании есть «физические»/«юридические лица».
        foreach (Values::rows($data['otherList'] ?? null) as $row) {
            $items[] = FounderEntry::fromArray($row, FounderEntry::OTHER);
        }

        // Архивная выгрузка ЕГРЮЛ — резерв, когда Credinform не дал учредителей.
        if ($items === []) {
            $items = self::fromUnifiedStateRegister($data);
        }

        return new self($items);
    }

    /**
     * @return list<FounderEntry>
     */
    public function current(): array
    {
        return array_values(array_filter($this->items, fn (FounderEntry $entry) => $entry->isCurrent()));
    }

    /**
     * @return list<FounderEntry>
     */
    public function archive(): array
    {
        return array_values(array_filter($this->items, fn (FounderEntry $entry) => ! $entry->isCurrent()));
    }

    /**
     * Все записи для показа: действующие, затем архивные.
     *
     * @return list<FounderEntry>
     */
    public function all(): array
    {
        return [...$this->current(), ...$this->archive()];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * ShareholdersByUnifiedStateRegister: список выписок, внутри каждой —
     * foundersInRegisterList. Имя приходит в nameRu, доля — в sharePercent,
     * номинальная сумма в share процентом не является.
     *
     * @param  array<string, mixed>  $data
     * @return list<FounderEntry>
     */
    private static function fromUnifiedStateRegister(array $data): array
    {
        $items = [];

        foreach (Values::rows($data['shareholderUnifiedStateRegisterList'] ?? null) as $dataset) {
            $rows = Values::rows($dataset['foundersInRegisterList'] ?? null);

            // Плоская форма без обёртки-выписки: запись сама похожа на учредителя.
            if ($rows === [] && isset($dataset['nameRu'])) {
                $rows = [$dataset];
            }

            foreach ($rows as $row) {
                $name = Values::str($row['nameRu'] ?? null) ?? Values::str($row['name'] ?? null);

                $items[] = FounderEntry::fromArray(
                    array_merge($row, [
                        'name' => $name,
                        'share' => Values::str($row['sharePercent'] ?? null),
                    ]),
                    self::unifiedStateRegisterType($row, $name),
                );
            }
        }

        return $items;
    }

    /**
     * В ЕГРЮЛ нет поля типа: ФИО узнаём по форме строки, остальное — организация.
     *
     * @param  array<string, mixed>  $row
     */
    private static function unifiedStateRegisterType(array $row, ?string $name): string
    {
        if (Values::str($row['lastNameRu'] ?? null) !== null) {
            return FounderEntry::PERSON;
        }

        return $name !== null && self::looksLikeFullName($name)
            ? FounderEntry::PERSON
            : FounderEntry::COMPANY;
    }

    private static function looksLikeFullName(string $name): bool
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];

        if (count($words) < 2 || count($words) > 4) {
            return false;
        }

        foreach ($words as $word) {
            if (in_array(mb_strtoupper($word), self::LEGAL_FORM_WORDS, true)) {
                return false;
            }

            if (preg_match('/^[А-ЯЁA-Z][А-ЯЁA-Zа-яёa-z-]*$/u', $word) !== 1) {
                return false;
            }
        }

        return true;
    }
}
