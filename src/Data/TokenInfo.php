<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Carbon\CarbonImmutable;

/**
 * Состояние токена доступа без самого значения: когда получен и когда
 * истекает. Показывается на служебной странице.
 */
final readonly class TokenInfo
{
    public function __construct(
        public ?CarbonImmutable $receivedAt = null,
        public ?CarbonImmutable $expiresAt = null,
        public ?CarbonImmutable $now = null,
    ) {}

    public static function between(
        ?CarbonImmutable $receivedAt,
        ?CarbonImmutable $expiresAt,
        ?CarbonImmutable $now = null,
    ): self {
        return new self($receivedAt, $expiresAt, $now);
    }

    public function isExpired(): ?bool
    {
        if ($this->expiresAt === null) {
            return null;
        }

        return ($this->now ?? CarbonImmutable::now())->greaterThanOrEqualTo($this->expiresAt);
    }

    public function statusLabel(): string
    {
        return match ($this->isExpired()) {
            true => 'Истёк',
            false => 'Действует',
            null => 'Неизвестно',
        };
    }

    public function remainingLabel(): ?string
    {
        if ($this->expiresAt === null) {
            return null;
        }

        $now = $this->now ?? CarbonImmutable::now();

        if ($now->greaterThanOrEqualTo($this->expiresAt)) {
            return null;
        }

        $minutes = (int) ceil($now->diffInMinutes($this->expiresAt));

        if ($minutes < 60) {
            return $minutes.' мин';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours.' ч'.($rest > 0 ? ' '.$rest.' мин' : '');
    }
}
