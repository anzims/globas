<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\CapitalHistory;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class CapitalBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::CapitalHistory;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::ShareCapitalHistory;
    }

    protected function blockKey(): string
    {
        return 'capital';
    }

    protected function view(): string
    {
        return 'globas::livewire.capital';
    }

    #[Computed]
    public function capitalHistory(): ?CapitalHistory
    {
        $data = $this->payload();

        return $data === null ? null : CapitalHistory::fromArray($data);
    }
}
