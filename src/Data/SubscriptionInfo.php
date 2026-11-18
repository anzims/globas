<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Диагностика подписки: состояние учётной записи и срок тарифа, а не данные
 * компании. Блок выключен по умолчанию — показывать его на карточке нет смысла.
 */
final readonly class SubscriptionInfo
{
    public function __construct(
        public ?int $objectsRemaining = null,
        public ?string $tariffName = null,
        public ?CarbonImmutable $validUntil = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $data = Values::map($data['subscription'] ?? $data);

        return new self(
            objectsRemaining: Values::int($data['objectsRemaining'] ?? null),
            tariffName: Values::str($data['tariffName'] ?? null) ?? Values::str($data['name'] ?? null),
            validUntil: Values::date($data['validUntil'] ?? null) ?? Values::date($data['dateTo'] ?? null),
        );
    }
}
