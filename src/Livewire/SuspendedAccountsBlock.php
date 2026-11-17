<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\SuspendedAccounts;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class SuspendedAccountsBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::SuspendedAccounts;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::DecisionsAboutSuspendedBankAccounts;
    }

    protected function blockKey(): string
    {
        return 'suspended-accounts';
    }

    protected function view(): string
    {
        return 'globas::livewire.suspended-accounts';
    }

    #[Computed]
    public function suspendedAccounts(): ?SuspendedAccounts
    {
        $data = $this->payload();

        return $data === null ? null : SuspendedAccounts::fromArray($data);
    }
}
