<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;

/**
 * Запрос секции: всё, что нужно и для HTTP, и для ключа кэша.
 *
 * Дискриминатор — стабильная часть тела запроса. Хешировать тело нельзя:
 * BalanceSheets шлёт `to = now()`, и такой ключ промахивался бы всегда.
 */
final readonly class SectionRequest
{
    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(
        public SectionKey $section,
        public Endpoint $endpoint,
        public string $companyId,
        public array $body = [],
        public string $discriminator = '',
        public ?string $language = null,
    ) {}
}
