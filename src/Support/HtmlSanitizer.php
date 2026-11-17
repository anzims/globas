<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Единственное место, где HTML из API попадает в шаблон: белый список тегов,
 * без обработчиков событий и javascript:-ссылок.
 */
final class HtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><b><strong><i><em><u><ul><ol><li><table><thead><tbody><tr><td><th><span><div><a>';

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = strip_tags($html, self::ALLOWED_TAGS);

        $clean = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/iu', '', $clean) ?? $clean;
        $clean = preg_replace('/(href\s*=\s*["\']?)\s*javascript:[^"\'>\s]*/iu', '$1#', $clean) ?? $clean;

        return trim($clean) === '' ? null : trim($clean);
    }

    public static function looksLikeHtml(string $text): bool
    {
        return $text !== strip_tags($text);
    }
}
