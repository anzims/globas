<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Addresses;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class AddressesBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Addresses;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::AddressesByCredinform;
    }

    protected function blockKey(): string
    {
        return 'addresses';
    }

    protected function view(): string
    {
        return 'globas::livewire.addresses';
    }

    #[Computed]
    public function addresses(): ?Addresses
    {
        $data = $this->payload();

        return $data === null ? null : Addresses::fromArray($data);
    }
}
