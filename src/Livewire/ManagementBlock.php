<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Management;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class ManagementBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Management;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::ManagementByUnifiedStateRegister;
    }

    #[Computed]
    public function management(): ?Management
    {
        $data = $this->cachedPayload();

        return $data === null ? null : Management::fromArray($data);
    }

    protected function blockKey(): string
    {
        return 'management';
    }

    protected function view(): string
    {
        return 'globas::livewire.management';
    }
}
