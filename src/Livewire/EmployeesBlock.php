<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Employees;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Livewire\Concerns\LoadsSection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

final class EmployeesBlock extends Component
{
    use LoadsSection;

    public function mount(string $inn, ?string $numberType = null): void
    {
        $this->bootSection($inn, $numberType);
    }

    protected function sectionKey(): SectionKey
    {
        return SectionKey::Employees;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::NumberOfEmployees;
    }

    #[Computed]
    public function employees(): ?Employees
    {
        $data = $this->cachedPayload();

        return $data === null ? null : Employees::fromArray($data);
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.employees';

        return view($view);
    }
}
