<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Data\SroParticipations;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Участие в СРО.
 *
 * Отдельного эндпоинта у Глобас нет: секция приходит из
 * `CompanySection/GetCompaniesSections` по `sectionKeyList: [GetSRO]`,
 * поэтому запрос отличается от остальных блоков телом.
 */
final class SroBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Sro;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::GetCompaniesSections;
    }

    protected function blockKey(): string
    {
        return 'sro';
    }

    protected function view(): string
    {
        return 'globas::livewire.sro';
    }

    #[Computed]
    public function sro(): ?SroParticipations
    {
        $data = $this->payload();

        return $data === null ? null : SroParticipations::fromArray($data);
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::Sro,
            endpoint: Endpoint::GetCompaniesSections,
            companyId: $companyId,
            body: [
                'companyIdList' => [$companyId],
                'sectionKeyList' => ['GetSRO'],
            ],
        );
    }
}
