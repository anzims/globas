<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\BalanceSheets;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class BalanceBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::BalanceSheets;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::BalanceSheets;
    }

    protected function blockKey(): string
    {
        return 'balance';
    }

    protected function view(): string
    {
        return 'globas::livewire.balance';
    }

    #[Computed]
    public function balanceSheets(): ?BalanceSheets
    {
        $data = $this->payload();

        return $data === null ? null : BalanceSheets::fromArray($data);
    }
}
