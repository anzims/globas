<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Безопасное чтение значений из ответов API: форма меняется без предупреждения,
 * поэтому неожиданный тип — это null, а не TypeError.
 */
final class Values
{
    public static function str(mixed $value): ?string
    {
        return match (true) {
            is_string($value) => $value === '' ? null : $value,
            is_int($value), is_float($value) => (string) $value,
            default => null,
        };
    }

    public static function int(mixed $value): ?int
    {
        return match (true) {
            is_int($value) => $value,
            is_string($value), is_float($value) => is_numeric($value) ? (int) $value : null,
            default => null,
        };
    }

    public static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rows(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
