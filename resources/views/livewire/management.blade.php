@php($title = 'Руководство')
<div>
    @if ($state === 'disabled')
        {{-- Блок выключен в config('globas.blocks.enabled'). --}}
    @elseif ($this->management)
        <x-globas::management
            :section="$this->management"
            :archive="$this->archive"
            :variant="$variant"
            :is-entrepreneur="$this->isEntrepreneur"
        />
    @elseif ($state === 'idle')
        @if ($variant === 'cards')
            <x-sat::card :title="$title">
                <div wire:init="load" class="grid gap-2">
                    <x-sat::skeleton shape="text" class="w-1/2" />
                    <x-sat::skeleton shape="text" class="w-1/3" />
                </div>
            </x-sat::card>
        @else
            <div wire:init="load" class="py-1">
                <x-sat::skeleton shape="text" class="w-1/2" />
            </div>
        @endif
    @elseif ($state === 'empty' && $error === null)
        {{-- Секция пуста: пустой DTO, чтобы сработали правила вида (плашка или
             скрытие у ИП). Архив Credinform при этом не теряется. --}}
        <x-globas::management
            :section="new \Anzims\Globas\Data\Management"
            :archive="$this->archive"
            :variant="$variant"
            :is-entrepreneur="$this->isEntrepreneur"
        />
    @elseif ($variant === 'summary')
    @elseif ($variant === 'cards')
        <x-sat::card :title="$title">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @else
        <x-globas::compact-row :label="'Руководитель'">{{ $error ?? 'нет данных' }}</x-globas::compact-row>
    @endif
</div>
