<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Список заказов за период (`Order/GetList`). Кэшируется отдельной
 * диагностической секцией; опрос статуса заказа идёт мимо кэша.
 */
final readonly class Orders
{
    /**
     * @param  list<OrderInfo>  $items
     */
    public function __construct(
        public array $items = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        foreach (Values::rows($data['orderList'] ?? $data) as $row) {
            $items[] = OrderInfo::fromArray($row);
        }

        return new self($items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return list<OrderInfo>
     */
    public function forCompany(string $companyId): array
    {
        return array_values(array_filter(
            $this->items,
            fn (OrderInfo $order): bool => $order->companyId === $companyId,
        ));
    }
}
