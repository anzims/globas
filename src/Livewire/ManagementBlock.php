<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Management;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Livewire\Concerns\LoadsSection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

final class ManagementBlock extends Component
{
    use LoadsSection;

    public function mount(string $inn, ?string $numberType = null): void
    {
        $this->bootSection($inn, $numberType);
    }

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

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.management';

        return view($view);
    }
}
