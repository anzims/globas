<?php

declare(strict_types=1);

namespace Anzims\Globas\Client;

/**
 * Настройки транспорта из `config('globas.http')`.
 */
final readonly class HttpClientSettings
{
    public function __construct(
        public int $timeout = 30,
        public int $connectTimeout = 15,
        public int $retryTimes = 3,
        public int $retrySleepMs = 500,
        public mixed $proxy = null,
    ) {}

    public static function fromConfig(): self
    {
        $http = (array) config('globas.http', []);
        $retry = (array) ($http['retry'] ?? [3, 500]);

        return new self(
            timeout: (int) ($http['timeout'] ?? 30),
            connectTimeout: (int) ($http['connect_timeout'] ?? 15),
            retryTimes: (int) ($retry[0] ?? 3),
            retrySleepMs: (int) ($retry[1] ?? 500),
            proxy: $http['proxy'] ?? null,
        );
    }
}
