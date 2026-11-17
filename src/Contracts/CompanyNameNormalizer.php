<?php

declare(strict_types=1);

namespace Anzims\Globas\Contracts;

use Anzims\Globas\Data\NormalizedName;

interface CompanyNameNormalizer
{
    public function normalize(string $name): NormalizedName;
}
