<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Отчёт по критериям ФНС: ответ — карта «группа → строки», поэтому группы
 * восстанавливаются по ключам ответа, а не по отдельному полю.
 */
final readonly class CriteriaReport
{
    /**
     * @param  list<CriteriaGroup>  $groups
     */
    public function __construct(public array $groups = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $source = Values::map($data['criteriaGroups'] ?? $data);
        $groups = [];

        foreach ($source as $key => $rows) {
            $items = [];

            foreach (Values::rows($rows) as $row) {
                $items[] = CriteriaItem::fromArray($row);
            }

            if ($items === []) {
                continue;
            }

            $groups[] = new CriteriaGroup(
                title: is_numeric($key) ? null : $key,
                items: $items,
            );
        }

        return new self($groups);
    }

    public function isEmpty(): bool
    {
        return $this->groups === [];
    }
}
