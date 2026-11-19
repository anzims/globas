<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\SroParticipations;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Участие в СРО — прямой эндпоинт `CompanyInformation/SRO`.
 *
 * Запросу достаточно companyId: язык и страну клиент добавляет сам.
 */
final class SroBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Sro;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::Sro;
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
}
