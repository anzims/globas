<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Адрес из AddressesByCredinform. Производные строки и стиль считаются здесь,
 * чтобы шаблоны только выводили готовое (эталон lara11 — GlobasAddress).
 */
final readonly class AddressItem
{
    public function __construct(
        public ?string $postCode = null,
        public ?string $region = null,
        public ?string $city = null,
        public ?string $street = null,
        public ?string $addressType = null,
        public ?CarbonImmutable $updateDate = null,
        public ?string $falseAddressReason = null,
        public ?string $falseAddressGrn = null,
        public ?CarbonImmutable $falseAddressDate = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $region = $data['region'] ?? null;

        return new self(
            postCode: Values::str($data['postCode'] ?? null),
            region: is_array($region) ? Values::str($region['name'] ?? null) : Values::str($region),
            city: Values::str($data['city'] ?? null),
            street: Values::str($data['street'] ?? null),
            addressType: Values::str($data['addressType'] ?? null),
            updateDate: Values::date($data['addressUpdateDate'] ?? null),
            falseAddressReason: Values::str($data['falseAddressReason'] ?? null),
            falseAddressGrn: Values::str($data['falseAddressGRN'] ?? null),
            falseAddressDate: Values::date($data['falseAddressDate'] ?? null),
        );
    }

    /**
     * «454119, Челябинская обл., г. Челябинск, шоссе Копейское, д. 29».
     */
    public function line(): string
    {
        return implode(', ', $this->parts());
    }

    /**
     * Ссылка на поиск Яндекс.Карт по текстовому адресу. Координат в ответе
     * AddressesByCredinform нет (только кладр/коды регионов), поэтому ищем
     * по строке адреса.
     */
    public function mapUrl(): ?string
    {
        $line = $this->line();

        return $line === '' ? null : 'https://yandex.ru/maps/?text='.rawurlencode($line);
    }

    /**
     * Части адреса по порядку, пустые опущены.
     *
     * @return list<string>
     */
    public function parts(): array
    {
        return array_values(array_filter(
            [$this->postCode, $this->region, $this->city, $this->street],
            static fn (?string $part): bool => $part !== null && trim($part) !== '',
        ));
    }

    /**
     * «открытые источники 29.12.2021».
     */
    public function updateLine(): ?string
    {
        return $this->updateDate === null
            ? null
            : 'открытые источники '.$this->updateDate->format('d.m.Y');
    }

    public function isFalse(): bool
    {
        return $this->falseAddressReason !== null && trim($this->falseAddressReason) !== '';
    }

    /**
     * «Сведения об адресе в ЕГРЮЛ признаны недостоверными <причина со строчной>
     * (ГРН … от DD.MM.YYYY)».
     */
    public function falseLine(): ?string
    {
        if (! $this->isFalse()) {
            return null;
        }

        $line = 'Сведения об адресе в ЕГРЮЛ признаны недостоверными '
            .self::lowerFirst((string) $this->falseAddressReason);

        if ($this->falseAddressGrn !== null) {
            $line .= ' (ГРН '.$this->falseAddressGrn;

            if ($this->falseAddressDate !== null) {
                $line .= ' от '.$this->falseAddressDate->format('d.m.Y');
            }

            $line .= ')';
        }

        return $line;
    }

    /**
     * Класс блока с недостоверным адресом (эталон lara11).
     */
    public function style(): string
    {
        return $this->isFalse() ? 'text-red-800 bg-red-100' : '';
    }

    private static function lowerFirst(string $value): string
    {
        return mb_strtolower(mb_substr($value, 0, 1)).mb_substr($value, 1);
    }
}
