<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

/**
 * Группа аффилированных компаний одного типа связи.
 *
 * В блоке показываем первые SHOWN_LIMIT записей: у холдингов бывает до
 * 898 строк, рендерить их все в карточке нельзя.
 */
final readonly class AffiliatedGroup
{
    public const SHOWN_LIMIT = 10;

    /**
     * @param  list<AffiliatedCompany>  $items
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $items,
    ) {}

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return list<AffiliatedCompany>
     */
    public function shown(): array
    {
        return array_slice($this->items, 0, self::SHOWN_LIMIT);
    }

    public function hiddenCount(): int
    {
        return max(0, $this->count() - count($this->shown()));
    }
}
