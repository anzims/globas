<?php

declare(strict_types=1);

namespace Anzims\Globas\Sections;

use Anzims\Globas\Cache\CacheKeyFactory;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\CompanyIdentity;
use Anzims\Globas\Data\CompanyLookupResult;
use Anzims\Globas\Enums\Country;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Support\Values;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;

/**
 * ИНН/ОГРН → companyId. Дешёвый кэшированный вызов, поэтому каждый блок
 * разрешает компанию сам и не зависит от остальных.
 */
final class CompanyResolver
{
    /**
     * @param  array{0: int, 1: int}  $ttl
     */
    public function __construct(
        private readonly GlobasClient $client,
        private readonly Repository $cache,
        private readonly CacheKeyFactory $keys,
        private readonly string $language = 'Russian',
        private readonly array $ttl = [60 * 60 * 24, 60 * 60 * 48],
        private readonly int $negativeTtl = 60 * 60,
    ) {}

    public function resolve(
        string $number,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
        Country $country = Country::Russia,
        ?string $language = null,
    ): CompanyLookupResult {
        $language ??= $this->language;
        $key = $this->keys->company($country, $type, $number, $language);

        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            return $this->fromCache($cached);
        }

        $lock = $this->lock($key);

        if ($lock === null) {
            return $this->fetch($key, $number, $type, $country, $language);
        }

        try {
            // Пока один блок ходит в поиск, остальные ждут и получают его результат.
            return $lock->block(15, function () use ($key, $number, $type, $country, $language): CompanyLookupResult {
                $cached = $this->cache->get($key);

                if (is_array($cached)) {
                    return $this->fromCache($cached);
                }

                return $this->fetch($key, $number, $type, $country, $language);
            });
        } catch (LockTimeoutException) {
            return $this->fetch($key, $number, $type, $country, $language);
        }
    }

    /**
     * Поиск компании и запись результата в кэш.
     */
    private function fetch(
        string $key,
        string $number,
        RegistrationNumberType $type,
        Country $country,
        string $language,
    ): CompanyLookupResult {
        try {
            $payload = $this->client->raw(Endpoint::SearchCompany, [
                'language' => $language,
                'SearchCompanyParameters' => [
                    'country' => $country->value,
                    'registrationNumber' => $type === RegistrationNumberType::Reg ? $number : null,
                    'taxNumber' => $type === RegistrationNumberType::Tax ? $number : null,
                    'includeAddedKindOfActivity' => false,
                ],
            ]);
        } catch (GlobasException $e) {
            // Сбой не кэшируется: следующий показ должен попробовать снова.
            return CompanyLookupResult::failed($e->getMessage());
        }

        $row = Values::rows($payload['companyDataList'] ?? null)[0] ?? null;

        if ($row === null) {
            $result = CompanyLookupResult::notFound('Компания не найдена или нерезидент');
            $this->cache->put($key, ['status' => $result->status->value, 'reason' => $result->reason], $this->negativeTtl);

            return $result;
        }

        $identity = CompanyIdentity::fromArray($row);

        if ($identity->companyId === '') {
            return CompanyLookupResult::failed('В ответе поиска нет companyId');
        }

        $this->cache->put($key, ['status' => 'found', 'data' => $row], max(60, $this->ttl[0]));

        return CompanyLookupResult::found($identity);
    }

    /**
     * Блокировка резолва: при холодном кэше параллельные блоки делают один запрос.
     * Если хранилище кэша не поддерживает блокировки — работаем без них.
     */
    private function lock(string $key): ?Lock
    {
        try {
            $store = $this->cache->getStore();

            return $store instanceof LockProvider
                ? $store->lock($key.':resolve', 10)
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Компания только из кэша: без HTTP. Для mount() у блоков — если записи нет,
     * блок рисует скелетон и грузится через wire:init.
     */
    public function peek(
        string $number,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
        Country $country = Country::Russia,
        ?string $language = null,
    ): ?CompanyIdentity {
        $cached = $this->cache->get($this->keys->company($country, $type, $number, $language ?? $this->language));

        if (! is_array($cached) || ($cached['status'] ?? null) !== 'found') {
            return null;
        }

        $data = $cached['data'] ?? null;

        return is_array($data) ? CompanyIdentity::fromArray($data) : null;
    }

    /**
     * @param  array<string, mixed>  $cached
     */
    private function fromCache(array $cached): CompanyLookupResult
    {
        $status = Values::str($cached['status'] ?? null);

        if ($status === 'found') {
            $data = $cached['data'] ?? null;

            if (is_array($data)) {
                return CompanyLookupResult::found(CompanyIdentity::fromArray($data));
            }
        }

        return CompanyLookupResult::notFound(Values::str($cached['reason'] ?? null));
    }
}
