<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Участие компании в СРО.
 *
 * Ответ `GetCompaniesSections` кладёт секцию в
 * `companiesData.{companyId}.sroInfo`, внутри — `sroMemberList`. Если секции
 * нет вовсе — это отдельное состояние «данных нет», не равное «не участвует»:
 * API отдаёт `sroInfo` только при наличии членства.
 *
 * Порядок показа (действующие выше, затем по названию) считается здесь,
 * а не в шаблонах.
 */
final readonly class SroParticipations
{
    /**
     * @param  list<SroMembership>  $items
     */
    public function __construct(
        public array $items = [],
        public bool $hasData = false,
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

        foreach (Values::rows($section['sroMemberList'] ?? null) as $row) {
            $items[] = SroMembership::fromArray($row);
        }

        return new self(items: $items, hasData: true);
    }

    /**
     * Записи для показа: действующие выше, внутри групп — по названию СРО.
     *
     * @return list<SroMembership>
     */
    public function all(): array
    {
        $items = $this->items;

        usort($items, static function (SroMembership $a, SroMembership $b): int {
            if ($a->isActive() !== $b->isActive()) {
                return $a->isActive() ? -1 : 1;
            }

            return strnatcasecmp($a->name ?? '', $b->name ?? '');
        });

        return $items;
    }

    /**
     * @return list<SroMembership>
     */
    public function active(): array
    {
        return array_values(array_filter($this->items, static fn (SroMembership $item): bool => $item->isActive()));
    }

    public function activeCount(): int
    {
        return count($this->active());
    }

    public function hasActive(): bool
    {
        return $this->activeCount() > 0;
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * Подпись для пустых состояний: секции нет — «нет данных», секция есть,
     * но членства нет — «не найдено». null, когда есть что показывать.
     */
    public function line(): ?string
    {
        if (! $this->hasData) {
            return 'нет данных';
        }

        return $this->isEmpty() ? 'Участие в СРО не найдено' : null;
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
        if (is_array($data['sroMemberList'] ?? null)) {
            return $data;
        }

        $companies = $data['companiesData'] ?? null;

        if (! is_array($companies)) {
            return null;
        }

        foreach ($companies as $company) {
            if (is_array($company) && is_array($company['sroInfo'] ?? null)) {
                return $company['sroInfo'];
            }
        }

        return null;
    }
}
