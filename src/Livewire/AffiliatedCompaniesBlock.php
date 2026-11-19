<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\AffiliatedCompanies;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Аффилированные компании — прямой эндпоинт `AffiliatedCompanies`.
 *
 * Без явного `affiliationTypes` API отвечает 200 и пустотой, поэтому список
 * типов связи передаётся всегда. Пагинации нет: ответ приходит целиком и
 * живёт в кэше секции, а блок показывает сводку и первые записи групп.
 */
final class AffiliatedCompaniesBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::AffiliatedCompanies;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::AffiliatedCompanies;
    }

    protected function blockKey(): string
    {
        return 'affiliated';
    }

    protected function view(): string
    {
        return 'globas::livewire.affiliated';
    }

    #[Computed]
    public function affiliated(): ?AffiliatedCompanies
    {
        $data = $this->payload();

        if ($data === null) {
            return $this->state === 'empty' && $this->error === null
                ? new AffiliatedCompanies
                : null;
        }

        return AffiliatedCompanies::fromArray($data);
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::AffiliatedCompanies,
            endpoint: Endpoint::AffiliatedCompanies,
            companyId: $companyId,
            body: [
                'affiliationTypes' => AffiliatedCompanies::AFFILIATION_TYPES,
            ],
        );
    }
}
