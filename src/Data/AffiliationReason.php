<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\NameCase;
use Anzims\Globas\Support\Values;

/**
 * Причина аффилированности: физлицо, компания или «нечёткое» юрлицо.
 *
 * `contributionPercent` — доля причины в аффилированной компании. Ноль и
 * null не показываем: у крупных холдингов так приходит треть записей.
 */
final readonly class AffiliationReason
{
    public const KIND_PERSON = 'person';

    public const KIND_COMPANY = 'company';

    public const KIND_LEGAL_ENTITY = 'legal_entity';

    public function __construct(
        public string $kind = self::KIND_COMPANY,
        public ?string $name = null,
        public ?string $taxNumber = null,
        public ?float $share = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, string $kind): self
    {
        return new self(
            kind: $kind,
            name: $kind === self::KIND_PERSON ? self::personName($data) : self::companyName($data),
            taxNumber: Values::str($data['taxNumber'] ?? null),
            share: is_numeric($data['contributionPercent'] ?? null)
                ? (float) $data['contributionPercent']
                : null,
        );
    }

    /**
     * Доля строкой; null — если доли нет или она нулевая.
     */
    public function shareText(): ?string
    {
        if ($this->share === null || $this->share <= 0.0) {
            return null;
        }

        $text = rtrim(rtrim(number_format($this->share, 2, ',', ' '), '0'), ',');

        return $text.' %';
    }

    public function label(): ?string
    {
        if ($this->name === null) {
            return null;
        }

        $share = $this->shareText();

        return $share === null ? $this->name : $this->name.' ('.$share.')';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function personName(array $data): ?string
    {
        $parts = array_filter([
            Values::str($data['lastNameRu'] ?? null),
            Values::str($data['firstNameRu'] ?? null),
            Values::str($data['patronymicRu'] ?? null),
        ], static fn (?string $part): bool => $part !== null);

        return $parts === [] ? null : NameCase::convert(implode(' ', $parts));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function companyName(array $data): ?string
    {
        return Values::str($data['captionName'] ?? null)
            ?? Values::str($data['name'] ?? null)
            ?? Values::str($data['shortName'] ?? null);
    }
}
