<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Anzims\Globas\Contracts\LinkResolver;

final class NullLinkResolver implements LinkResolver
{
    public function listUrl(?string $typeKey, ?string $name): ?string
    {
        return null;
    }

    public function company(string $inn): ?string
    {
        return null;
    }
}
