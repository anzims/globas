<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\TaxRegime;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

/**
 * Налоговый режим — прямой эндпоинт `FederalTaxServiceOpenData`.
 *
 * На главной показываем только строку режима; остальные ряды ответа DTO
 * сохраняет, но блок их пока не выводит.
 */
final class TaxRegimeBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::TaxRegime;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::FederalTaxServiceOpenData;
    }

    protected function blockKey(): string
    {
        return 'tax_regime';
    }

    protected function view(): string
    {
        return 'globas::livewire.tax-regime';
    }

    #[Computed]
    public function regime(): ?TaxRegime
    {
        $data = $this->payload();

        if ($data === null) {
            return $this->state === 'empty' && $this->error === null
                ? new TaxRegime
                : null;
        }

        return TaxRegime::fromArray($data);
    }
}
