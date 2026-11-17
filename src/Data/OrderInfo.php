<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Enums\OrderStatus;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

final readonly class OrderInfo
{
    public function __construct(
        public ?string $orderGuid = null,
        public OrderStatus $status = OrderStatus::Failed,
        public ?CarbonImmutable $orderDate = null,
        public ?string $companyId = null,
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
        );
    }
}
