<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class SuspendedAccounts
{
    /**
     * @param  list<SuspendedDecision>  $decisions
     */
    public function __construct(
        public bool $dataExists = false,
        public bool $decisionsExist = false,
        public ?CarbonImmutable $lastUpdateDate = null,
        public array $decisions = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $decisions = [];

        foreach (Values::rows($data['decisionsAboutSuspendedBankAccountsList'] ?? null) as $row) {
            $decisions[] = SuspendedDecision::fromArray($row);
        }

        usort($decisions, fn (SuspendedDecision $a, SuspendedDecision $b) => $b->decisionDate <=> $a->decisionDate);

        return new self(
            dataExists: (bool) ($data['isDataExists'] ?? false),
            decisionsExist: (bool) ($data['isDecisionsExist'] ?? false),
            lastUpdateDate: self::utcDate($data['lastUpdateDate'] ?? null),
            decisions: $decisions,
        );
    }

    /**
     * `lastUpdateDate` API отдаёт в UTC (так его читает lara11). Показывать его
     * надо в поясе приложения: иначе у обновлений после 19:00 UTC уезжает дата.
     */
    private static function utcDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC')
                ->setTimezone((string) config('app.timezone', 'UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * «Нет данных» — только когда API не отдал сведений вовсе.
     * Явное «решений нет» — это отдельное состояние, а не пустота.
     */
    public function isEmpty(): bool
    {
        return ! $this->dataExists;
    }

    public function hasDecisions(): bool
    {
        return $this->dataExists && $this->decisionsExist && $this->decisions !== [];
    }

    /**
     * Данные Globas обновлялись не сегодня: показываем дату и ждём обновления.
     */
    public function isStale(): bool
    {
        return $this->lastUpdateDate === null || ! $this->lastUpdateDate->isToday();
    }

    public function updatedAt(): ?string
    {
        return $this->lastUpdateDate?->format('d.m.Y H:i');
    }

    /**
     * Плашка цвета как в lara11: зелёная — решений нет и данные свежие,
     * жёлтая — данных нет или они не сегодняшние, красная — решения есть.
     */
    public function statusClass(): string
    {
        return match (true) {
            $this->isEmpty() => 'bg-yellow-100 text-yellow-900',
            $this->hasDecisions() => 'bg-red-100 text-red-900',
            $this->isStale() => 'bg-yellow-100 text-yellow-900',
            default => 'bg-green-100 text-green-900',
        };
    }
}
