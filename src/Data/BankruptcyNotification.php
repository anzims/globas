<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

use Anzims\Globas\Support\Format;
use Anzims\Globas\Support\Values;
use Carbon\CarbonImmutable;

/**
 * Одно сообщение о банкротстве.
 *
 * Общий DTO для двух каналов. У основного источника есть группа типа
 * (`notificationTypeGroup(+Key)`) и стороны, но нет `notificationTypeKey`;
 * у «Коммерсанта» наоборот — только `notificationTypeKey`, без сторон и
 * групп. Поэтому подпись типа берётся как группа, если она есть, иначе тип.
 *
 * Суда, номера дела и ссылки на публикацию в ответе нет — только дата, тип,
 * номер, текст, дополнительный текст и источник. `notificationDate` приходит
 * без времени. Аннулирование описано двумя зеркальными парами полей:
 * `annulated*` — сообщение аннулирует другое, `annulled*` — аннулировано само.
 */
final readonly class BankruptcyNotification
{
    /**
     * Идентификаторы источников из живых ответов.
     */
    public const SOURCES = [
        304 => 'ЕФРСБ',
        319 => 'Федресурс',
        44 => 'Коммерсантъ',
    ];

    /**
     * @param  list<string>  $sides
     */
    public function __construct(
        public ?string $number = null,
        public ?CarbonImmutable $date = null,
        public ?string $type = null,
        public ?string $typeKey = null,
        public ?string $group = null,
        public ?string $groupKey = null,
        public ?string $text = null,
        public ?string $additionalText = null,
        public ?string $source = null,
        public ?int $sourceId = null,
        public array $sides = [],
        public ?string $annuls = null,
        public ?string $annulledBy = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $sourceId = Values::int($data['notificationSourceId'] ?? null);

        return new self(
            number: Values::str($data['notificationNumber'] ?? null),
            date: Values::date($data['notificationDate'] ?? null),
            type: Values::str($data['notificationType'] ?? null),
            typeKey: Values::str($data['notificationTypeKey'] ?? null),
            group: Values::str($data['notificationTypeGroup'] ?? null),
            groupKey: Values::str($data['notificationTypeGroupKey'] ?? null),
            text: Values::str($data['notificationText'] ?? null),
            additionalText: Values::str($data['notificationAdditionalInformationText'] ?? null),
            source: Values::str($data['notificationSource'] ?? null)
                ?? ($sourceId !== null ? (self::SOURCES[$sourceId] ?? null) : null),
            sourceId: $sourceId,
            sides: self::sides($data['notificationSideList'] ?? null),
            annuls: Values::str($data['annulatedNotificationNumber'] ?? null),
            annulledBy: Values::str($data['annulledNotificationNumber'] ?? null),
        );
    }

    public function dateText(): ?string
    {
        return Format::date($this->date);
    }

    /**
     * Группа типа для основного источника, тип — для «Коммерсанта».
     */
    public function typeLabel(): string
    {
        return $this->group ?? $this->type ?? 'Сообщение';
    }

    public function sourceLabel(): ?string
    {
        return $this->source;
    }

    /**
     * Первые строки текста для свёрнутой записи: переводы строк схлопнуты.
     */
    public function summary(int $limit = 180): ?string
    {
        if ($this->text === null) {
            return null;
        }

        $line = trim((string) preg_replace('/\s+/u', ' ', $this->text));

        return mb_strlen($line) > $limit ? mb_substr($line, 0, $limit).'…' : $line;
    }

    public function isAnnulled(): bool
    {
        return $this->annulledBy !== null;
    }

    /**
     * @return list<string>
     */
    private static function sides(mixed $value): array
    {
        $sides = [];

        foreach (Values::rows($value) as $row) {
            $side = Values::str($row['side'] ?? null) ?? Values::str($row['sideGroup'] ?? null);

            if ($side !== null) {
                $sides[$side] = true;
            }
        }

        return array_keys($sides);
    }
}
