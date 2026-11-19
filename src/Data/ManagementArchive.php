<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Руководители по данным Credinform (`ManagementByCredinform`): отдельная
 * секция, отдельный кэш. Текущий руководитель — из ЕГРЮЛ; данные Credinform
 * нужны, когда ЕГРЮЛ пуст или доступ ограничен.
 */
final readonly class ManagementArchive
{
    /**
     * @param  list<ManagementArchiveEntry>  $items  история: записи с датой окончания
     * @param  list<ManagementArchiveEntry>  $current  действующие: без даты окончания
     */
    public function __construct(
        public array $items = [],
        public array $current = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];
        $current = [];

        $lists = ['naturalPersonList' => 'person', 'companyList' => 'company'];

        foreach ($lists as $key => $type) {
            foreach (Values::rows($data[$key] ?? null) as $row) {
                $entry = ManagementArchiveEntry::fromArray($row, $type);

                // Действующие — без даты окончания; история — с ней. isMain
                // у Credinform стоит и у исторических записей, поэтому им
                // не фильтруем.
                if ($entry->endDate === null) {
                    $current[] = $entry;

                    continue;
                }

                $items[] = $entry;
            }
        }

        // Сортировка по дате окончания, убывание.
        usort($items, fn (ManagementArchiveEntry $a, ManagementArchiveEntry $b) => ($b->endDate ?? $b->date) <=> ($a->endDate ?? $a->date));

        return new self($items, $current);
    }

    /**
     * Действующие руководители Credinform в форме записей ЕГРЮЛ: показываются,
     * только когда в ЕГРЮЛ текущих записей нет.
     *
     * @return list<ManagementPerson>
     */
    public function currentPeople(): array
    {
        return array_map(fn (ManagementArchiveEntry $entry): ManagementPerson => new ManagementPerson(
            name: $entry->name,
            position: $entry->position,
            taxNumber: $entry->taxNumber,
            beginDate: $entry->beginDate,
            endDate: $entry->endDate,
            isCompany: $entry->isCompany,
            isMain: true,
        ), $this->current);
    }

    /**
     * История пуста. Действующие записи Credinform живут отдельно — см. currentPeople().
     */
    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
