<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Support\CriteriaTemplate;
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

    /**
     * Шаблон отчёта — часть тела и дискриминатора: без него API отвечает 400,
     * а разные шаблоны не должны делить одну запись кэша.
     */
    protected function sectionRequest(string $companyId): SectionRequest
    {
        $template = CriteriaTemplate::id();

        return new SectionRequest(
            section: SectionKey::CriteriaReport,
            endpoint: Endpoint::CriteriaReport,
            companyId: $companyId,
            body: ['templateId' => $template],
            discriminator: 'template:'.$template,
        );
    }

    public function load(): void
    {
        if (CriteriaTemplate::id() === '') {
            $this->state = 'error';
            $this->error = CriteriaTemplate::MISSING_MESSAGE;

            return;
        }

        parent::load();
    }

    #[Computed]
    public function criteriaReport(): ?CriteriaReport
    {
        $data = $this->payload();

        return $data === null ? null : CriteriaReport::fromArray($data);
    }
}
