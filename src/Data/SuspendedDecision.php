<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class SuspendedDecision
{
    public function __construct(
        public ?CarbonImmutable $decisionDate = null,
        public ?CarbonImmutable $placedAt = null,
        public ?string $number = null,
        public ?string $basis = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            decisionDate: Values::date($data['decisionDate'] ?? null),
            placedAt: Values::date($data['dateAndTimeOfPlacingInformation'] ?? null),
            number: Values::str($data['decisionNumber'] ?? null),
            basis: Values::str($data['baseCodeDescription'] ?? null),
        );
    }

    /**
     * Заголовок решения как в lara11: «12-3 от 02.02.2026».
     */
    public function label(): ?string
    {
        $parts = array_filter([
            $this->number,
            $this->decisionDate !== null ? 'от '.$this->decisionDate->format('d.m.Y') : null,
        ]);

        return $parts === [] ? null : implode(' ', $parts);
    }
}
