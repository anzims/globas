<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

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
            lastUpdateDate: Values::date($data['lastUpdateDate'] ?? null),
            decisions: $decisions,
        );
    }

    public function isEmpty(): bool
    {
        return ! $this->dataExists || ! $this->decisionsExist || $this->decisions === [];
    }
}
