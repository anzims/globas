<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Anzims\Globas\Contracts\LinkResolver;

/**
 * Ссылки из конфига приложения: `globas.links.company` — шаблон с `{inn}`.
 */
final class ConfiguredLinkResolver implements LinkResolver
{
    public function __construct(
        private readonly ?string $companyTemplate = null,
    ) {}

    public function listUrl(?string $typeKey, ?string $name): ?string
    {
        return null;
    }

    public function company(string $inn): ?string
    {
        if ($this->companyTemplate === null || trim($this->companyTemplate) === '') {
            return null;
        }

        return str_replace('{inn}', rawurlencode($inn), $this->companyTemplate);
    }
}
