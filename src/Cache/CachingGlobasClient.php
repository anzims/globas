<?php

declare(strict_types=1);

namespace Anzims\Globas\Cache;

use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;

/**
 * Декоратор клиента: секции читаются через SectionCache, «нет данных»
 * помечается коротко. Поиск компаний и заказы идут мимо этого кэша.
 */
final class CachingGlobasClient implements GlobasClient
{
    public function __construct(
        private readonly GlobasClient $client,
        private readonly SectionCache $cache,
    ) {}

    public function section(SectionRequest $request): array
    {
        if ($this->cache->isEmpty($request)) {
            return [];
        }

        $data = $this->cache->get($request, fn (): array => $this->client->section($request));

        if ($data === []) {
            $this->cache->markEmpty($request);
        }

        return $data;
    }

    public function raw(Endpoint $endpoint, array $body = []): array
    {
        return $this->client->raw($endpoint, $body);
    }
}
