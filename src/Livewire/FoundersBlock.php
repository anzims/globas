<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Founders;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class FoundersBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Founders;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::ShareholdersByCredinform;
    }

    protected function blockKey(): string
    {
        return 'founders';
    }

    protected function view(): string
    {
        return 'globas::livewire.founders';
    }

    #[Computed]
    public function founders(): ?Founders
    {
        $data = $this->payload();

        return $data === null ? null : Founders::fromArray($data);
    }
}
