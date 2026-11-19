<?php

declare(strict_types=1);

namespace Anzims\Globas\Client;

use Anzims\Globas\Contracts\AccessTokenProvider;
use Anzims\Globas\Data\TokenInfo;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Exceptions\AuthenticationException;
use Anzims\Globas\Exceptions\InvalidResponseException;
use Anzims\Globas\Exceptions\TransportException;
use Anzims\Globas\Support\Values;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;

/**
 * Токен доступа: кэш с детерминированным TTL и локом на одновременный вход.
 *
 * `flexible` здесь не применяется: отозванный токен не должен «доживать»
 * в окне неактуальности.
 */
final class CachedAccessTokenProvider implements AccessTokenProvider
{
    public function __construct(
        private readonly Factory $http,
        private readonly Repository $cache,
        private readonly HttpClientSettings $settings,
        private readonly string $cacheKey,
        private readonly string $baseUrl,
        private readonly string $apiVersion,
        private readonly string $user,
        private readonly string $password,
        private readonly int $ttl = 3600,
    ) {}

    public function token(): string
    {
        $cached = $this->cache->get($this->cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $store = $this->cache->getStore();

        $callback = function (): string {
            $cached = $this->cache->get($this->cacheKey);

            if (is_string($cached) && $cached !== '') {
                return $cached;
            }

            $token = $this->fetch();
            $ttl = max(60, $this->ttl);

            $this->cache->put($this->cacheKey, $token, $ttl);
            $this->cache->put($this->metaKey(), [
                'receivedAt' => Carbon::now()->toIso8601String(),
                'expiresAt' => Carbon::now()->addSeconds($ttl)->toIso8601String(),
            ], $ttl);

            return $token;
        };

        $token = $store instanceof LockProvider
            ? $store->lock($this->cacheKey.':lock', 10)->block(10, $callback)
            : $callback();

        if (! is_string($token) || $token === '') {
            throw new AuthenticationException('Не удалось получить токен Глобас');
        }

        return $token;
    }

    public function forget(): void
    {
        $this->cache->forget($this->cacheKey);
        $this->cache->forget($this->metaKey());
    }

    public function status(): ?TokenInfo
    {
        $meta = $this->cache->get($this->metaKey());

        if (! is_array($meta)) {
            return null;
        }

        return TokenInfo::between(
            Values::date($meta['receivedAt'] ?? null),
            Values::date($meta['expiresAt'] ?? null),
        );
    }

    private function metaKey(): string
    {
        return $this->cacheKey.':meta';
    }

    private function fetch(): string
    {
        if ($this->user === '' || $this->password === '') {
            throw new AuthenticationException('Не заданы GLOBAS_USER и GLOBAS_PASSWORD');
        }

        $options = array_filter([
            'timeout' => $this->settings->timeout,
            'connect_timeout' => $this->settings->connectTimeout,
            'proxy' => $this->settings->proxy,
        ], fn (mixed $value): bool => $value !== null);

        try {
            $response = $this->http
                ->withOptions($options)
                ->acceptJson()
                ->asJson()
                ->post(Endpoint::AccessKey->url($this->baseUrl, $this->apiVersion), [
                    'username' => $this->user,
                    'password' => $this->password,
                ]);
        } catch (ConnectionException $e) {
            throw new TransportException('Глобас недоступен: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new AuthenticationException('Глобас отклонил учётные данные: HTTP '.$response->status());
        }

        $json = $response->json();
        $token = is_array($json) ? Values::str($json['accessKey'] ?? null) : null;

        if ($token === null) {
            throw new InvalidResponseException('В ответе GetAccessKey нет accessKey');
        }

        return $token;
    }
}
