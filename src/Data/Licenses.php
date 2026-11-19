<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Лицензии компании — прямой эндпоинт `CompanyInformation/Licenses`.
 *
 * По умолчанию API отдаёт только действующие лицензии и `data.totalCount`
 * совпадает с их числом. Если данных нет совсем, ответ приходит без ключа
 * `data` — это состояние «данных нет», отдельное от «лицензий нет».
 */
final readonly class Licenses
{
    /**
     * Сколько записей показываем в блоке; остальные — только в счётчике.
     */
    public const SHOWN_LIMIT = 10;

    /**
     * @param  list<License>  $items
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

        foreach (Values::rows($data['licenseList'] ?? null) as $row) {
            $items[] = License::fromArray($row);
        }

        return new self(
            items: $items,
            hasData: true,
            totalCount: Values::int($data['totalCount'] ?? null),
        );
    }

    /**
     * @return list<License>
     */
    public function active(): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (License $license): bool => $license->isActive(),
        ));
    }

    public function activeCount(): int
    {
        return $this->totalCount ?? count($this->active());
    }

    public function indefiniteCount(): int
    {
        return count(array_filter(
            $this->items,
            static fn (License $license): bool => $license->isIndefinite(),
        ));
    }

    /**
     * @return list<string>
     */
    public function industries(): array
    {
        $names = [];

        foreach ($this->items as $license) {
            if ($license->industry !== null) {
                $names[$license->industry] = true;
            }
        }

        return array_keys($names);
    }

    /**
     * @return list<License>
     */
    public function shown(): array
    {
        return array_slice($this->items, 0, self::SHOWN_LIMIT);
    }

    public function hiddenCount(): int
    {
        return max(0, count($this->items) - self::SHOWN_LIMIT);
    }

    public function isEmpty(): bool
    {
        return $this->items === [] && ($this->totalCount ?? 0) === 0;
    }

    /**
     * Строка сводки; три состояния: данные есть, лицензий нет, данных нет.
     */
    public function line(): string
    {
        if (! $this->hasData) {
            return 'Данные о лицензиях отсутствуют';
        }

        if ($this->isEmpty()) {
            return 'Лицензии отсутствуют';
        }

        $line = 'Действующих лицензий: '.$this->activeCount();

        if (($indefinite = $this->indefiniteCount()) > 0) {
            $line .= ', из них бессрочных — '.$indefinite;
        }

        $industries = $this->industries();

        if ($industries !== []) {
            $line .= '. '.implode(', ', $industries);
        }

        return $line;
    }
}
