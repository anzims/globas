<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CompanyIdentity;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Livewire\Concerns\LoadsSection;
use Anzims\Globas\Sections\CompanyResolver;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Карточка компании: поиск + реквизиты. Грузится независимо от остальных блоков.
 */
final class CompanyCardBlock extends Component
{
    use LoadsSection;

    public function mount(string $inn, ?string $numberType = null): void
    {
        $this->bootSection($inn, $numberType);
    }

    protected function sectionKey(): SectionKey
    {
        return SectionKey::BasicInformation;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::BasicInformation;
    }

    #[Computed]
    public function identity(): ?CompanyIdentity
    {
        return app(CompanyResolver::class)->peek($this->inn, $this->registrationType());
    }

    #[Computed]
    public function basic(): ?BasicInformation
    {
        $data = $this->cachedPayload();

        return $data === null ? null : BasicInformation::fromArray($data);
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.company-card';

        return view($view);
    }
}
