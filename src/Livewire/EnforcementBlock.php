<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\EnforcementProceedings;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Исполнительные производства — прямой эндпоинт
 * `CompanyInformation/EnforcementProceedings`.
 *
 * API по умолчанию отдаёт только активные производства — ровно то, что
 * считает сводка блока, поэтому запрос явно просит `results: [Active]` и
 * максимальный лимит записей. Суммы и счётчики считает DTO.
 */
final class EnforcementBlock extends SectionBlock
{
    /**
     * Максимум, который принимает API.
     */
    private const LIMIT = 500;

    protected function sectionKey(): SectionKey
    {
        return SectionKey::EnforcementProceedings;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::EnforcementProceedings;
    }

    protected function blockKey(): string
    {
        return 'enforcement';
    }

    protected function view(): string
    {
        return 'globas::livewire.enforcement';
    }

    #[Computed]
    public function enforcement(): ?EnforcementProceedings
    {
        $data = $this->payload();

        if ($data === null) {
            // Пустой ответ API — это «данных нет», а не ошибка: показываем
            // серую плашку, как в эталоне. Отличаем от ненайденной компании
            // по отсутствию ошибки.
            return $this->state === 'empty' && $this->error === null
                ? new EnforcementProceedings
                : null;
        }

        return EnforcementProceedings::fromArray($data);
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::EnforcementProceedings,
            endpoint: Endpoint::EnforcementProceedings,
            companyId: $companyId,
            body: [
                'results' => ['Active'],
                'limit' => self::LIMIT,
            ],
        );
    }
}
