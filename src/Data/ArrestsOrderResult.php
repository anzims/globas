<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;

/**
 * Ответ на заказ справки. 400 с `commentRu` — нормальный исход: заказ не принят.
 */
final readonly class ArrestsOrderResult
{
    public function __construct(
        public ?string $orderGuid = null,
        public ?string $comment = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            orderGuid: Values::str($data['orderGuid'] ?? null),
            comment: Values::str($data['commentRu'] ?? null) ?? Values::str($data['comment'] ?? null),
        );
    }

    public function isAccepted(): bool
    {
        return $this->orderGuid !== null;
    }

    public function alreadyOrdered(): bool
    {
        return $this->comment !== null && mb_stripos($this->comment, 'уже заказывали') !== false;
    }
}
