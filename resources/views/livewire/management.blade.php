<div>
    @if ($state === 'ready' && $this->management)
        <x-globas::management :section="$this->management" />
    @elseif ($state === 'error')
        <x-sat::card title="Руководство">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @elseif ($state === 'empty')
        <x-sat::card title="Руководство">
            <p class="text-ui-sm text-ui-muted">{{ $error ?? 'Данных о руководстве нет' }}</p>
        </x-sat::card>
    @else
        <x-sat::card title="Руководство">
            <div wire:init="load" class="grid gap-2">
                <x-sat::skeleton shape="text" class="w-1/2" />
                <x-sat::skeleton shape="text" class="w-1/3" />
            </div>
        </x-sat::card>
    @endif
</div>
