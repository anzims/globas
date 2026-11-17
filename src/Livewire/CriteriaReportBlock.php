<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class CriteriaReportBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::CriteriaReport;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::CriteriaReport;
    }

    protected function blockKey(): string
    {
        return 'criteria-report';
    }

    protected function view(): string
    {
        return 'globas::livewire.criteria-report';
    }

    #[Computed]
    public function criteriaReport(): ?CriteriaReport
    {
        $data = $this->payload();

        return $data === null ? null : CriteriaReport::fromArray($data);
    }
}
