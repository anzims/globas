<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class Management
{
    /**
     * @param  list<ManagementPerson>  $items
     */
    public function __construct(public array $items = []) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['managementList'] ?? null) as $row) {
            $items[] = ManagementPerson::fromArray($row);
        }

        return new self($items);
    }

    /**
     * Действующие записи: как на сайте — все позиции, кроме точных дублей
     * (тот же человек и та же дата). Порядок — по дате назначения, свежие выше.
     *
     * @return list<ManagementPerson>
     */
    public function current(): array
    {
        $seen = [];
        $items = [];

        foreach ($this->items as $person) {
            if (! $person->isCurrent()) {
                continue;
            }

            $personKey = $person->taxNumber ?? mb_strtolower(trim((string) $person->name));
            $key = $personKey.'|'.($person->beginDate?->format('Y-m-d') ?? '');

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $items[] = $person;
        }

        usort($items, fn (ManagementPerson $a, ManagementPerson $b) => ($b->beginDate?->getTimestamp() ?? 0) <=> ($a->beginDate?->getTimestamp() ?? 0));

        return $items;
    }

    /**
     * Плашка «Информация о распределении полномочий отсутствует в ЕГРЮЛ».
     *
     * ВНИМАНИЕ: временная эвристика — API не отдаёт отдельного признака.
     * Считаем, что признак есть, если действующая запись (без endDate) пришла
     * без должности; пустая секция тоже считается таким случаем. Точное
     * правило уточняется у Credinform.
     */
    public function showsNoDistributionNotice(): bool
    {
        if ($this->isEmpty()) {
            return true;
        }

        foreach ($this->items as $person) {
            if ($person->endDate === null && ($person->position === null || trim($person->position) === '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Архив назначений.
     *
     * @return list<ManagementPerson>
     */
    public function archive(): array
    {
        return array_values(array_filter($this->items, fn (ManagementPerson $person) => ! $person->isCurrent()));
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
