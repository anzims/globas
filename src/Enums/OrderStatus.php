<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

/**
 * Статус заказа в `Order/GetList`.
 */
enum OrderStatus: string
{
    case Created = 'Created';
    case Processing = 'Processing';
    case Ready = 'Ready';
    case Failed = 'Failed';

    case Unknown = 'Unknown';

    public static function fromApi(?string $status): self
    {
        return $status === null ? self::Unknown : (self::tryFrom($status) ?? self::Unknown);
    }

    public function isReady(): bool
    {
        return $this === self::Ready;
    }

    public function isFinished(): bool
    {
        return $this === self::Ready || $this === self::Failed;
    }
}
