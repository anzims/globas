<div>
    @if ($state === 'ready' && $this->identity)
        <x-globas::company-card :identity="$this->identity" :basic="$this->basic" />
    @elseif ($state === 'error')
        <x-sat::card title="Компания">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @elseif ($state === 'empty')
        <x-sat::card title="Компания">
            <p class="text-ui-sm text-ui-muted">{{ $error ?? 'Компания не найдена' }}</p>
        </x-sat::card>
    @else
        <x-sat::card title="Компания">
            <div wire:init="load" class="grid gap-2">
                <x-sat::skeleton shape="text" class="w-2/3" />
                <x-sat::skeleton shape="text" class="w-1/2" />
                <x-sat::skeleton shape="text" class="w-1/3" />
            </div>
        </x-sat::card>
    @endif
</div>
