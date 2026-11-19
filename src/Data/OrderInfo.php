<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Enums\OrderStatus;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Заказ Глобас: справка или отчёт, который тарифицируется отдельно.
 */
final readonly class OrderInfo
{
    public function __construct(
        public ?string $orderGuid = null,
        public OrderStatus $status = OrderStatus::Failed,
        public ?CarbonImmutable $orderDate = null,
        public ?string $companyId = null,
        public ?string $orderType = null,
        public ?int $points = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            orderGuid: Values::str($data['orderGuid'] ?? null),
            status: OrderStatus::fromApi(Values::str($data['orderStatus'] ?? null)),
            orderDate: Values::date($data['orderDate'] ?? null),
            companyId: Values::str($data['companyId'] ?? null),
            orderType: Values::str($data['orderType'] ?? null),
            points: Values::int($data['points'] ?? null),
        );
    }

    /**
     * Известные типы переводим, неизвестный показываем как есть, чтобы новый
     * тип заказа не прятался за «прочее».
     */
    public function typeLabel(): string
    {
        return match ($this->orderType) {
            'ArrestsOfAccounts' => 'Справка о блокировке счетов',
            null => 'Заказ',
            default => $this->orderType,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            OrderStatus::Created => 'Создан',
            OrderStatus::Processing => 'В обработке',
            OrderStatus::Ready => 'Готов',
            OrderStatus::Failed => 'Ошибка',
            OrderStatus::Unknown => 'Неизвестно',
        };
    }

    public function placedAtLabel(): ?string
    {
        return $this->orderDate?->format('d.m.Y H:i');
    }
}
