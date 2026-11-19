<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\EnforcementProceedings;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Исполнительные производства.
 *
 * Отдельного эндпоинта у Глобас нет: секция приходит из
 * `CompanySection/GetCompaniesSections` по `sectionKeyList`, поэтому запрос
 * отличается от остальных блоков телом и разбирается DTO, а не декодером.
 */
final class EnforcementBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::EnforcementProceedings;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::GetCompaniesSections;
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

        return $data === null ? null : EnforcementProceedings::fromArray($data);
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::EnforcementProceedings,
            endpoint: Endpoint::GetCompaniesSections,
            companyId: $companyId,
            body: [
                'companyIdList' => [$companyId],
                'sectionKeyList' => ['GetEnforcementProceedings'],
            ],
        );
    }
}
