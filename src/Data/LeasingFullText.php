<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\HtmlSanitizer;
use Anzims\Globas\Support\Values;

/**
 * Полный текст сообщения о лизинге. HTML очищается белым списком здесь,
 * чтобы в шаблон попадал уже безопасный фрагмент.
 */
final readonly class LeasingFullText
{
    public function __construct(
        public ?string $text = null,
        public bool $isHtml = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $raw = null;

        foreach (['notificationText', 'fullText', 'text', 'html'] as $key) {
            $raw = Values::str($data[$key] ?? null);

            if ($raw !== null) {
                break;
            }
        }

        if ($raw === null) {
            foreach ($data as $value) {
                if (is_string($value) && trim($value) !== '') {
                    $raw = $value;

                    break;
                }
            }
        }

        $isHtml = $raw !== null && HtmlSanitizer::looksLikeHtml($raw);

        return new self(
            text: $isHtml ? HtmlSanitizer::clean($raw) : $raw,
            isHtml: $isHtml,
        );
    }

    public function isEmpty(): bool
    {
        return $this->text === null;
    }
}
