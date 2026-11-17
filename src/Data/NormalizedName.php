<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

/**
 * Результат нормализации названия: короткая форма, ОПФ и признак замены.
 */
final readonly class NormalizedName
{
    public function __construct(
        public string $shortName,
        public ?string $legalForm = null,
        public bool $replaced = false,
    ) {}
}
