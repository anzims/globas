<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Число с ранговым сокращением: 16 700 000 → «16,7 млн».
 */
final readonly class RankedNumber
{
    public function __construct(
        public float $value,
        public float $rankValue,
        public string $rank,
    ) {}

    public static function from(mixed $value): ?self
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        [$rankValue, $rank] = match (true) {
            abs($number) > 1_000_000_000 => [round($number / 1_000_000_000, 2), ' млрд'],
            abs($number) > 1_000_000 => [round($number / 1_000_000, 2), ' млн'],
            abs($number) > 10_000 => [round($number / 1_000, 2), ' тыс.'],
            default => [$number, ''],
        };

        return new self($number, $rankValue, $rank);
    }

    /**
     * Сокращённый вид: «16,7 млн».
     */
    public function short(): string
    {
        return number_format($this->rankValue, 2, ',', ' ').$this->rank;
    }

    /**
     * Полное значение без разделителей: «16700000».
     */
    public function full(): string
    {
        return number_format($this->value, 0, '', ' ');
    }

    public function isNegative(): bool
    {
        return $this->value < 0;
    }
}
