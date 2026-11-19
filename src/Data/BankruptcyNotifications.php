<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Сообщения о банкротстве — общий DTO для двух каналов:
 * `NotificationsBankruptcy` (ЕФРСБ/Федресурс) и
 * `NotificationsBankruptcyKommersant`.
 *
 * Основной источник без `sideGroups: ["Debtor"]` отдаёт сообщения, где
 * компания — кредитор, покупатель или участник торгов, поэтому блок всегда
 * просит сторону «Должник». `data` приходит и при нуле сообщений
 * (`totalCount: 0`, без `notificationList`); отсутствие ключа `data` —
 * отдельное состояние «данных нет».
 */
final readonly class BankruptcyNotifications
{
    public const SHOWN_LIMIT = 10;

    /**
     * Сторона, в которой компания — сам должник.
     */
    public const DEBTOR_SIDE_GROUPS = ['Debtor'];

    /**
     * @param  list<BankruptcyNotification>  $items
     */
    public function __construct(
        public array $items = [],
        public bool $hasData = false,
        public ?int $totalCount = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        if ($data === []) {
            return new self;
        }

        $items = [];

        foreach (Values::rows($data['notificationList'] ?? null) as $row) {
            $items[] = BankruptcyNotification::fromArray($row);
        }

        return new self(
            items: $items,
            hasData: true,
            totalCount: Values::int($data['totalCount'] ?? null),
        );
    }

    public function count(): int
    {
        return $this->totalCount ?? count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [] && $this->count() === 0;
    }

    /**
     * @return list<BankruptcyNotification>
     */
    public function shown(): array
    {
        return array_slice($this->items, 0, self::SHOWN_LIMIT);
    }

    public function hiddenCount(): int
    {
        return max(0, $this->count() - count($this->shown()));
    }

    /**
     * Диапазон лет по загруженным сообщениям.
     *
     * @return array{from: int, to: int}|null
     */
    public function years(): ?array
    {
        $years = [];

        foreach ($this->items as $item) {
            if ($item->date !== null) {
                $years[] = (int) $item->date->format('Y');
            }
        }

        if ($years === []) {
            return null;
        }

        return ['from' => min($years), 'to' => max($years)];
    }

    /**
     * Строка сводки; три состояния: сообщения есть, сообщений нет,
     * данных нет.
     */
    public function line(): string
    {
        if (! $this->hasData) {
            return 'Данные о банкротстве отсутствуют';
        }

        if ($this->isEmpty()) {
            return 'Сообщений о банкротстве нет';
        }

        $line = 'Сообщений о банкротстве: '.$this->count();
        $years = $this->years();

        if ($years !== null && $years['from'] !== $years['to']) {
            $line .= ' за '.$years['from'].'–'.$years['to'];
        } elseif ($years !== null) {
            $line .= ' за '.$years['from'];
        }

        return $line;
    }
}
