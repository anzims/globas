<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Компании, по которым уже запрашивались данные в текущем тарифном периоде.
 *
 * API отдаёт только список `companyId` без дат и без аргументов: период —
 * текущий, поэтому «попала ли компания» решается проверкой членства.
 */
final readonly class TariffPeriod
{
    /**
     * @param  list<string>  $companyIds
     */
    public function __construct(
        public array $companyIds = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $ids = [];

        foreach (Values::map($data['companyIdList'] ?? $data['companyIds'] ?? []) as $id) {
            if (is_string($id) && $id !== '') {
                $ids[] = $id;
            }
        }

        return new self($ids);
    }

    public function count(): int
    {
        return count($this->companyIds);
    }

    public function isEmpty(): bool
    {
        return $this->companyIds === [];
    }

    public function contains(?string $companyId): bool
    {
        if ($companyId === null || $companyId === '') {
            return false;
        }

        return in_array($companyId, $this->companyIds, true);
    }
}
