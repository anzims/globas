<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

/**
 * Чем ищем компанию: ИНН/УНП/РНН (tax) или ОГРН/БИН (reg).
 */
enum RegistrationNumberType: string
{
    case Tax = 'tax';

    case Reg = 'reg';
}
