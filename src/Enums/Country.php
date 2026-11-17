<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

/**
 * Страна регистрации контрагента. Значение уходит в API как есть.
 */
enum Country: string
{
    case Russia = 'Russia';
    case Belarus = 'Belarus';
    case Kazakhstan = 'Kazakhstan';
    case Kyrgyzstan = 'Kyrgyzstan';
    case Latvia = 'Latvia';
    case Moldova = 'Moldova';
    case Tajikistan = 'Tajikistan';
    case Ukraine = 'Ukraine';
}
