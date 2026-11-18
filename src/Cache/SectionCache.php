<?php

declare(strict_types=1);

namespace Anzims\Globas\Cache;

use Anzims\Globas\Data\SectionRequest;
use Closure;
use Illuminate\Contracts\Cache\Repository;

/**
 * Кэш секций. Две операции:
 *  - peek() — только чтение, без callback: безопасно в mount(), где любой HTTP
 *    означает «блок ждёт»;
 *  - get() — Cache::flexible (протухшее значение отдаётся сразу, обновление
 *    после ответа) либо обычный remember, если SWR выключен.
 */
final class SectionCache
{
    /**
     * @param  array<string, array{0: int, 1: int}>  $ttl
     */
    public function __construct(
        private readonly Repository $cache,
        private readonly CacheKeyFactory $keys,
        private readonly bool $swr = true,
        private readonly array $ttl = [],
    ) {}

    public function peek(SectionRequest $request): CacheResult
    {
        $value = $this->cache->get($this->keys->section($request));

        return is_array($value) ? CacheResult::hit($value) : CacheResult::miss();
    }

    /**
     * @param  Closure(): mixed  $callback
     * @return array<string, mixed>
     */
    public function get(SectionRequest $request, Closure $callback): array
    {
        $ttl = $this->ttlFor($request);

        $value = $this->swr
            ? $this->cache->flexible($this->keys->section($request), $ttl, $callback)
            : $this->cache->remember($this->keys->section($request), $ttl[0], $callback);

        return is_array($value) ? $value : [];
    }

    /**
     * Положить готовые данные в кэш без HTTP: прогрев и обновление после заказа.
     *
     * @param  array<string, mixed>  $data
     */
    public function put(SectionRequest $request, array $data): void
    {
        $ttl = $this->ttlFor($request);

        $this->cache->put($this->keys->section($request), $data, $ttl[1]);
    }

    public function forget(SectionRequest $request): void
    {
        $this->cache->forget($this->keys->section($request));
        $this->cache->forget($this->keys->negative($request));
    }

    /**
     * «Нет данных» кэшируется коротко и отдельной меткой: пустой ответ Глобас
     * — легальный исход, но он не должен залипать на сутки.
     */
    public function markEmpty(SectionRequest $request): void
    {
        $this->forget($request);
        $this->cache->put($this->keys->negative($request), true, $this->negativeTtl());
    }

    public function isEmpty(SectionRequest $request): bool
    {
        return (bool) $this->cache->get($this->keys->negative($request));
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function ttlFor(SectionRequest $request): array
    {
        $pair = $this->ttl[$request->section->ttlKey()] ?? $this->ttl['section'] ?? [60 * 60 * 24, 60 * 60 * 48];

        $fresh = (int) $pair[0];
        $stale = (int) $pair[1];

        return [$fresh, max($fresh, $stale)];
    }

    public function negativeTtl(): int
    {
        return (int) ($this->ttl['negative'] ?? [60 * 60, 60 * 60])[0];
    }
}
