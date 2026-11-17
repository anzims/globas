<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Arbitrage;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class ArbitrageBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Arbitrage;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::ArbitrageStatistics;
    }

    protected function blockKey(): string
    {
        return 'arbitrage';
    }

    protected function view(): string
    {
        return 'globas::livewire.arbitrage';
    }

    #[Computed]
    public function arbitrage(): ?Arbitrage
    {
        $data = $this->payload();

        return $data === null ? null : Arbitrage::fromArray($data);
    }
}
