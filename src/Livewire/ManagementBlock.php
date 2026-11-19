<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementArchive;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\GlobasManager;
use Anzims\Globas\Sections\CompanyResolver;
use Anzims\Globas\Support\LegalForm;
use Livewire\Attributes\Computed;

/**
 * Руководство: текущий — из ЕГРЮЛ, архив — отдельным запросом Credinform.
 * Два запроса внутри одного блока не мешают остальным блокам.
 */
final class ManagementBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Management;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::ManagementByUnifiedStateRegister;
    }

    protected function blockKey(): string
    {
        return 'management';
    }

    protected function view(): string
    {
        return 'globas::livewire.management';
    }

    public function load(): void
    {
        parent::load();

        if ($this->state === 'disabled') {
            return;
        }

        try {
            app(GlobasManager::class)->managementArchive($this->inn, $this->registrationType());
        } catch (GlobasException) {
            // Архив необязателен: блок продолжает показывать текущего руководителя.
        }
    }

    #[Computed]
    public function management(): ?Management
    {
        $data = $this->payload();

        return $data === null ? null : Management::fromArray($data);
    }

    #[Computed]
    public function isEntrepreneur(): bool
    {
        $identity = app(CompanyResolver::class)->peek($this->inn, $this->registrationType());

        return LegalForm::isEntrepreneur($identity?->legalForm);
    }

    #[Computed]
    public function archive(): ?ManagementArchive
    {
        $identity = app(CompanyResolver::class)->peek($this->inn, $this->registrationType());

        if ($identity === null) {
            return null;
        }

        $result = app(SectionCache::class)->peek(new SectionRequest(
            section: SectionKey::ManagementArchive,
            endpoint: Endpoint::ManagementByCredinform,
            companyId: $identity->companyId,
        ));

        return $result->found ? ManagementArchive::fromArray($result->value) : null;
    }
}
