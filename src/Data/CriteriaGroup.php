<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

final readonly class CriteriaGroup
{
    /**
     * @param  list<CriteriaItem>  $items
     */
    public function __construct(
        public ?string $title = null,
        public array $items = [],
    ) {}
}
