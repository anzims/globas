<?php

declare(strict_types=1);

namespace Anzims\Globas\Contracts;

/**
 * Ссылки на приложение (роуты) в ядро не входят: приложение привязывает свои.
 * Без привязки ссылок нет, и шаблоны рендерят текст.
 */
interface LinkResolver
{
    public function listUrl(?string $typeKey, ?string $name): ?string;

    /**
     * Ссылка на страницу контрагента по ИНН; null — рендерим текстом.
     */
    public function company(string $inn): ?string;
}
