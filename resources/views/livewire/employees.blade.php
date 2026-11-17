<div>
    @if ($state === 'ready' && $this->employees)
        <x-globas::employees :section="$this->employees" />
    @elseif ($state === 'error')
        <x-sat::card title="Среднесписочная численность">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @elseif ($state === 'empty')
        <x-sat::card title="Среднесписочная численность">
            <p class="text-ui-sm text-ui-muted">{{ $error ?? 'ССЧ не указана' }}</p>
        </x-sat::card>
    @else
        <x-sat::card title="Среднесписочная численность">
            <div wire:init="load" class="grid gap-2">
                <x-sat::skeleton shape="text" class="w-1/3" />
                <x-sat::skeleton shape="text" class="w-1/2" />
            </div>
        </x-sat::card>
    @endif
</div>
