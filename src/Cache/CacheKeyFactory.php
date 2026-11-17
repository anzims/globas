<?php

declare(strict_types=1);

namespace Anzims\Globas\Cache;

use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Country;
use Anzims\Globas\Enums\RegistrationNumberType;

/**
 * Ключи кэша. Версия входит в префикс: смена формы DTO инвалидирует кэш
 * сменой версии, без ручной чистки Redis.
 */
final class CacheKeyFactory
{
    public function __construct(
        private readonly string $prefix = 'globas:v1',
        private readonly string $language = 'Russian',
    ) {}

    public function section(SectionRequest $request): string
    {
        $discriminator = $request->discriminator === '' ? 'default' : $request->discriminator;

        return sprintf(
            '%s:section:%s:%s:%s:%s',
            $this->prefix,
            $request->section->value,
            $request->companyId,
            $discriminator,
            $request->language ?? $this->language,
        );
    }

    public function negative(SectionRequest $request): string
    {
        return $this->section($request).':empty';
    }

    /**
     * Поиск компании: результат зависит от страны, типа номера и языка,
     * поэтому всё это — часть ключа.
     */
    public function company(Country $country, RegistrationNumberType $type, string $number, ?string $language = null): string
    {
        return sprintf(
            '%s:company:%s:%s:%s:%s',
            $this->prefix,
            $country->value,
            $type->value,
            $number,
            $language ?? $this->language,
        );
    }

    public function token(): string
    {
        return $this->prefix.':token';
    }
}
