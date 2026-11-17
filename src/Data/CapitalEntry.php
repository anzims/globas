<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class CapitalEntry
{
    public function __construct(
        public ?CarbonImmutable $date = null,
        public ?string $value = null,
        public ?string $currencyCode = null,
        public ?string $sourceName = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $currency = Values::map($data['currency'] ?? null);
        $currencyCode = Values::str($currency['currencyCode'] ?? null) ?? Values::str($data['currencyCode'] ?? null);

        return new self(
            date: Values::date($data['date'] ?? null),
            value: Values::str($data['value'] ?? null),
            currencyCode: $currencyCode === 'RUB' ? '₽' : $currencyCode,
            sourceName: Values::str($data['sourceName'] ?? null),
        );
    }

    public function isFns(): bool
    {
        return $this->sourceName !== null && mb_stripos($this->sourceName, 'ФНС') !== false;
    }
}
