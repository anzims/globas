<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class EmployeeCount
{
    public function __construct(
        public ?CarbonImmutable $dataDate = null,
        public ?int $number = null,
        public ?string $source = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            dataDate: Values::date($data['dataDate'] ?? null),
            number: Values::int($data['number'] ?? null),
            source: Values::str($data['source'] ?? null),
        );
    }

    public function isFns(): bool
    {
        return $this->source !== null && mb_stripos($this->source, 'ФНС') !== false;
    }
}
