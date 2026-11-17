<?php

declare(strict_types=1);

namespace Anzims\Globas\Exceptions;

use RuntimeException;

/**
 * Базовое исключение пакета: любой сбой транспорта, авторизации или формата.
 *
 * «Нет данных» исключением не является — см. Data\CompanyLookupResult.
 */
class GlobasException extends RuntimeException {}
