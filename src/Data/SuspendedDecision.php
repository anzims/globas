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
        public ?string $bankName = null,
        public ?string $accountNumber = null,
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
            bankName: Values::str($data['bankName'] ?? null),
            accountNumber: Values::str($data['accountNumber'] ?? null),
        );
    }
}
