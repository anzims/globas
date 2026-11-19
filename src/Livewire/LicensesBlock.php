<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Licenses;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Лицензии — прямой эндпоинт `CompanyInformation/Licenses`.
 *
 * API по умолчанию отдаёт только действующие лицензии; запрос просит
 * максимальный лимит, чтобы счётчики и короткий список были полными.
 */
final class LicensesBlock extends SectionBlock
{
    /**
     * Максимум, который принимает API.
     */
    private const LIMIT = 500;

    protected function sectionKey(): SectionKey
    {
        return SectionKey::Licenses;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::Licenses;
    }

    protected function blockKey(): string
    {
        return 'licenses';
    }

    protected function view(): string
    {
        return 'globas::livewire.licenses';
    }

    #[Computed]
    public function licenses(): ?Licenses
    {
        $data = $this->payload();

        if ($data === null) {
            // Пустой ответ API — это «данных нет», а не ошибка: показываем
            // отдельное состояние. Отличаем от ненайденной компании по ошибке.
            return $this->state === 'empty' && $this->error === null
                ? new Licenses
                : null;
        }

        return Licenses::fromArray($data);
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::Licenses,
            endpoint: Endpoint::Licenses,
            companyId: $companyId,
            body: ['limit' => self::LIMIT],
        );
    }
}
