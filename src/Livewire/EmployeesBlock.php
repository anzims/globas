<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\Employees;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Livewire\Attributes\Computed;

final class EmployeesBlock extends SectionBlock
{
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

    protected function blockKey(): string
    {
        return 'employees';
    }

    protected function view(): string
    {
        return 'globas::livewire.employees';
    }
}
