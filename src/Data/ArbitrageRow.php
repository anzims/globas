<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

final readonly class ArbitrageRow
{
    public function __construct(
        public ?int $year = null,
        public ?string $side = null,
        public ?string $caseType = null,
        public ?string $caseStatus = null,
        public ?int $count = null,
        public ?float $sum = null,
        public ?string $outcome = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $sum = $data['caseSum'] ?? null;

        return new self(
            year: Values::int($data['year'] ?? null),
            side: Values::str($data['arbitrageSideCommonType'] ?? null),
            caseType: Values::str($data['arbitrageCaseType'] ?? null),
            caseStatus: Values::str($data['arbitrageCaseStatus'] ?? null),
            count: Values::int($data['caseCount'] ?? null),
            sum: is_numeric($sum) ? (float) $sum : null,
            outcome: Values::str($data['outcome'] ?? null),
        );
    }
}
