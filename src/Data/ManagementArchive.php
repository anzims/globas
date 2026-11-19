<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Архив руководителей по данным Credinform (`ManagementByCredinform`):
 * отдельная секция, отдельный кэш. Текущий руководитель — из ЕГРЮЛ.
 */
final readonly class ManagementArchive
{
    /**
     * @param  list<ManagementArchiveEntry>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        $lists = ['naturalPersonList' => 'person', 'companyList' => 'company'];

        foreach ($lists as $key => $type) {
            foreach (Values::rows($data[$key] ?? null) as $row) {
                $entry = ManagementArchiveEntry::fromArray($row, $type);

                // Архив — записи с датой окончания полномочий; isMain у Credinform
                // стоит и у исторических записей, поэтому им не фильтруем.
                if ($entry->endDate === null) {
                    continue;
                }

                $items[] = $entry;
            }
        }

        // Сортировка по дате окончания, убывание.
        usort($items, fn (ManagementArchiveEntry $a, ManagementArchiveEntry $b) => ($b->endDate ?? $b->date) <=> ($a->endDate ?? $a->date));

        return new self($items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
