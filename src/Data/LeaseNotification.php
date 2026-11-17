<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class LeaseNotification
{
    public function __construct(
        public ?string $type = null,
        public ?CarbonImmutable $date = null,
        public ?string $identifier = null,
        public ?string $number = null,
        public ?string $sourceId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: Values::str($data['notificationType'] ?? null),
            date: Values::date($data['notificationDate'] ?? null),
            identifier: Values::str($data['notificationIdentifier'] ?? null),
            number: Values::str($data['notificationNumber'] ?? null),
            sourceId: Values::str($data['notificationSourceId'] ?? null),
        );
    }

    public function isTermination(): bool
    {
        return $this->type === 'Прекращение договора финансовой аренды (лизинга)';
    }
}
