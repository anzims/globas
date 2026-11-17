<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

/**
 * Форма ответа API: полезная нагрузка лежит в корне или в ключе `data`.
 */
enum Envelope: string
{
    case Root = 'root';

    case Data = 'data';
}
