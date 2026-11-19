<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Activities;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class ActivitiesBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Activities;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::Activities;
    }

    protected function blockKey(): string
    {
        return 'activities';
    }

    protected function view(): string
    {
        return 'globas::livewire.activities';
    }

    #[Computed]
    public function activities(): ?Activities
    {
        $data = $this->payload();

        return $data === null ? null : Activities::fromArray($data);
    }
}
