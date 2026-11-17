<?php

declare(strict_types=1);

namespace Anzims\Globas\Contracts;

use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;

/**
 * Транспорт Глобас. Реализации: HttpGlobasClient (сеть) и
 * CachingGlobasClient (декоратор с кэшем по секциям).
 */
interface GlobasClient
{
    /**
     * Данные секции; конверт ответа уже распакован.
     *
     * @return array<string, mixed>
     */
    public function section(SectionRequest $request): array;

    /**
     * Запрос без кэша: поиск компании, заказы, служебные вызовы.
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function raw(Endpoint $endpoint, array $body = []): array;
}
