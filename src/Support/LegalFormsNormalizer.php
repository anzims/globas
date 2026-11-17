<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Anzims\Globas\Contracts\CompanyNameNormalizer;
use Anzims\Globas\Data\NormalizedName;

final class LegalFormsNormalizer implements CompanyNameNormalizer
{
    public function __construct(private readonly LegalForms $legalForms) {}

    public function normalize(string $name): NormalizedName
    {
        return $this->legalForms->normalize($name);
    }
}
