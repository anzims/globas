<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementArchive;
use Carbon\CarbonImmutable;

/**
 * Строки архива руководителей: история ЕГРЮЛ + Credinform, без дублей.
 */
final class ManagementArchiveRows
{
    /**
     * @return list<array{
     *     name: ?string, position: ?string, begin: ?CarbonImmutable, end: ?CarbonImmutable,
     *     tax: ?string, isCompany: bool, denied: bool
     * }>
     */
    public static function build(Management $section, ?ManagementArchive $archive): array
    {
        $rows = [];
        $seen = [];

        $push = function (?string $name, ?string $position, ?CarbonImmutable $begin, ?CarbonImmutable $end, ?string $tax, bool $isCompany, bool $denied) use (&$rows, &$seen): void {
            $key = mb_strtolower(trim((string) $name)).'|'.(($end ?? $begin)?->format('Y-m-d') ?? '');

            if (isset($seen[$key])) {
                return;
            }

            $seen[$key] = true;
            $rows[] = [
                'name' => $name,
                'position' => $position,
                'begin' => $begin,
                'end' => $end,
                'tax' => $tax,
                'isCompany' => $isCompany,
                'denied' => $denied,
            ];
        };

        foreach ($section->archive() as $person) {
            $push($person->name, $person->position, $person->beginDate, $person->endDate, $person->taxNumber, $person->isCompany, $person->isAccessDenied);
        }

        foreach ($archive->items ?? [] as $entry) {
            $push($entry->name, $entry->position, $entry->beginDate, $entry->endDate, $entry->taxNumber, $entry->isCompany, false);
        }

        usort($rows, fn (array $a, array $b) => ($b['end'] ?? $b['begin']) <=> ($a['end'] ?? $a['begin']));

        return $rows;
    }
}
