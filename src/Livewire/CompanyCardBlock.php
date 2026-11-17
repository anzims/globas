<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CompanyIdentity;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Sections\CompanyResolver;
use Livewire\Attributes\Computed;

/**
 * Карточка компании: поиск + реквизиты. Грузится независимо от остальных блоков.
 */
final class CompanyCardBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::BasicInformation;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::BasicInformation;
    }

    #[Computed]
    public function identity(): ?CompanyIdentity
    {
        return app(CompanyResolver::class)->peek($this->inn, $this->registrationType());
    }

    #[Computed]
    public function basic(): ?BasicInformation
    {
        $data = $this->cachedPayload();

        return $data === null ? null : BasicInformation::fromArray($data);
    }

    protected function blockKey(): string
    {
        return 'company_card';
    }

    protected function view(): string
    {
        return 'globas::livewire.company-card';
    }
}
