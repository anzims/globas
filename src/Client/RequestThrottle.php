<?php

declare(strict_types=1);

namespace Anzims\Globas\Client;

use Anzims\Globas\Exceptions\RateLimitExceededException;
use Illuminate\Cache\RateLimiter;

/**
 * Локальный лимит запросов на токен: защита от шквала параллельных запросов
 * (карточка ставит десяток блоков сразу) и от лимитов API, а не способ
 * экономии. Компания тарифицируется один раз за тарифный период независимо
 * от объёма; отдельно тарифицируются только заказы (выписка ЕГРЮЛ и ордер
 * по блокировке счетов ФНС).
 */
final class RequestThrottle
{
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly string $key = 'globas',
        private readonly int $maxAttempts = 60,
        private readonly int $decaySeconds = 60,
    ) {}

    public function hit(): void
    {
        if ($this->limiter->tooManyAttempts($this->key, $this->maxAttempts)) {
            throw new RateLimitExceededException(
                'Исчерпан локальный лимит запросов Глобас',
                $this->limiter->availableIn($this->key),
            );
        }

        $this->limiter->hit($this->key, $this->decaySeconds);
    }
}
