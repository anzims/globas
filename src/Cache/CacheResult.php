<?php

declare(strict_types=1);

namespace Anzims\Globas\Cache;

/**
 * Результат чтения кэша без вызова источника.
 */
final readonly class CacheResult
{
    /**
     * @param  array<string, mixed>|null  $value
     */
    private function __construct(
        public bool $found,
        public ?array $value = null,
    ) {}

    public static function miss(): self
    {
        return new self(false);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public static function hit(array $value): self
    {
        return new self(true, $value);
    }
}
