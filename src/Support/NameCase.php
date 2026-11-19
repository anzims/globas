<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * ФИО и названия из API приходят капсом: «ИВАНОВ ИВАН ИВАНОВИЧ».
 * Уже нормализованные строки (есть строчные буквы) не трогаем, аббревиатуры
 * (ООО, АО, ИП, ЭТП) сохраняем.
 */
final class NameCase
{
    private const ABBREVIATIONS = [
        'ООО', 'АО', 'ПАО', 'ЗАО', 'ОАО', 'ИП', 'ЭТП',
        'ФГУП', 'ГУП', 'МУП', 'АНО', 'НКО', 'ПК', 'ТСЖ',
    ];

    public static function convert(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }

        // Есть строчные буквы — считаем строку уже нормализованной.
        if (preg_match('/\p{Ll}/u', $value) === 1) {
            return $value;
        }

        $parts = preg_split('/(\s+)/u', trim($value), -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $value;
        }

        foreach ($parts as $index => $part) {
            if ($part === '' || preg_match('/^\s+$/u', $part) === 1) {
                continue;
            }

            $parts[$index] = self::convertToken($part);
        }

        return implode('', $parts);
    }

    private static function convertToken(string $token): string
    {
        if (in_array($token, self::ABBREVIATIONS, true)) {
            return $token;
        }

        $chunks = explode('-', $token);

        foreach ($chunks as $index => $chunk) {
            $chunks[$index] = preg_replace_callback(
                '/(\p{L}+)/u',
                fn (array $match): string => mb_strtoupper(mb_substr($match[1], 0, 1))
                    .mb_strtolower(mb_substr($match[1], 1)),
                $chunk,
            ) ?? $chunk;
        }

        return implode('-', $chunks);
    }
}
