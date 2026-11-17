<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\RecommendedLists;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class RecommendedListsBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::RecommendedLists;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::RecommendedLists;
    }

    protected function blockKey(): string
    {
        return 'recommended-lists';
    }

    protected function view(): string
    {
        return 'globas::livewire.recommended-lists';
    }

    #[Computed]
    public function recommendedLists(): ?RecommendedLists
    {
        $data = $this->payload();

        return $data === null ? null : RecommendedLists::fromArray($data);
    }
}
