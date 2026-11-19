<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Единственный источник ID шаблона отчёта «Критерии ФНС».
 *
 * Ключ конфига отсутствует — системный отчёт; ключ задан (в том числе пустой
 * строкой) — берём значение как есть, чтобы ошибку было видно, а не молча
 * подменялось дефолтом.
 */
final class CriteriaTemplate
{
    public const DEFAULT = 'e5fcd1fe-27a2-4ef5-b002-bff1020a9468';

    public const MISSING_MESSAGE = 'Шаблон отчёта «Критерии ФНС» не задан. Укажите GLOBAS_CRITERIA_TEMPLATE в .env '
        .'или globas.defaults.criteria_template в конфиге; ID шаблона — '
        .'https://globas.credinform.ru/ru-RU/settings/reports';

    public static function id(): string
    {
        $value = config('globas.defaults.criteria_template');

        if ($value === null) {
            return self::DEFAULT;
        }

        return trim((string) $value);
    }
}
