<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Диагностика подписки: состояние и сроки учётной записи, а не данные
 * компании. Живёт на служебной странице приложения.
 *
 * Поля `accessKey`, `points` и санкционные флаги ответа `GetInfo` намеренно
 * не разбираются: токен не должен попадать ни в DTO, ни во вьюху.
 */
final readonly class SubscriptionInfo
{
    public function __construct(
        public ?string $tariffName = null,
        public ?bool $active = null,
        public ?int $objectsCount = null,
        public ?int $objectsRemaining = null,
        public ?int $companiesMonitoring = null,
        public ?int $companiesMonitoringRemaining = null,
        public ?int $monthCount = null,
        public ?CarbonImmutable $subscriptionStart = null,
        public ?CarbonImmutable $subscriptionEnd = null,
        public ?CarbonImmutable $tariffPeriodStart = null,
        public ?CarbonImmutable $tariffPeriodEnd = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $data = Values::map($data['subscription'] ?? $data);

        return new self(
            tariffName: Values::str($data['name'] ?? null) ?? Values::str($data['tariffName'] ?? null),
            active: is_bool($data['active'] ?? null) ? $data['active'] : null,
            objectsCount: Values::int($data['objectsCount'] ?? null),
            objectsRemaining: Values::int($data['objectsRemaining'] ?? null),
            companiesMonitoring: Values::int($data['companiesMonitoring'] ?? null),
            companiesMonitoringRemaining: Values::int($data['companiesMonitoringRemaining'] ?? null),
            monthCount: Values::int($data['monthCount'] ?? null),
            subscriptionStart: Values::date($data['startDateSubscription'] ?? null),
            subscriptionEnd: Values::date($data['endDateSubscription'] ?? null),
            tariffPeriodStart: Values::date($data['startDateTariffPeriod'] ?? null),
            tariffPeriodEnd: Values::date($data['endDateTariffPeriod'] ?? null),
        );
    }

    public function isEmpty(): bool
    {
        return $this->tariffName === null
            && $this->objectsRemaining === null
            && $this->subscriptionEnd === null;
    }

    public function statusLabel(): string
    {
        return match ($this->active) {
            true => 'Активна',
            false => 'Неактивна',
            null => 'Неизвестно',
        };
    }

    /**
     * Израсходовано объектов в текущем тарифном периоде.
     */
    public function usedObjects(): ?int
    {
        if ($this->objectsCount === null || $this->objectsRemaining === null) {
            return null;
        }

        return max(0, $this->objectsCount - $this->objectsRemaining);
    }

    /**
     * Остаток в процентах от лимита: 0…100, с одним знаком.
     */
    public function remainingPercent(): ?float
    {
        $used = $this->usedObjects();

        if ($used === null || $this->objectsCount === null || $this->objectsCount <= 0) {
            return null;
        }

        return round(max(0, $this->objectsRemaining ?? 0) / $this->objectsCount * 100, 1);
    }

    /**
     * Строка для карточки: «27 616 из 30 000 (92,1 %)».
     */
    public function objectsLabel(): ?string
    {
        if ($this->objectsRemaining === null) {
            return null;
        }

        if ($this->objectsCount === null) {
            return (string) $this->objectsRemaining;
        }

        $percent = $this->remainingPercent();

        return $this->objectsRemaining.' из '.$this->objectsCount
            .($percent === null ? '' : ' ('.str_replace('.', ',', (string) $percent).' %)');
    }
}
