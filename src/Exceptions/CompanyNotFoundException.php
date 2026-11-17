<?php

declare(strict_types=1);

namespace Anzims\Globas\Exceptions;

/**
 * Компания не найдена. В штатном потоке вместо исключения возвращается
 * Data\CompanyLookupResult::notFound(); исключение оставлено для кода,
 * которому нужен жёсткий отказ.
 */
final class CompanyNotFoundException extends GlobasException {}
