@php($title = 'Компания')
<div>
    @if ($state === 'disabled')
        {{-- Блок выключен в config('globas.blocks.enabled'). --}}
    @elseif ($this->identity && $this->basic)
        <x-globas::company-card :identity="$this->identity" :basic="$this->basic" :variant="$variant" />
    @elseif ($state === 'idle')
        @if ($variant === 'cards')
            <x-sat::card :title="$title">
                <div wire:init="load" class="grid gap-2">
                    <x-sat::skeleton shape="text" class="w-2/3" />
                    <x-sat::skeleton shape="text" class="w-1/2" />
                    <x-sat::skeleton shape="text" class="w-1/3" />
                </div>
            </x-sat::card>
        @elseif ($variant === 'header')
            <div wire:init="load" class="pb-2">
                <x-sat::skeleton shape="text" class="w-1/3" />
            </div>
        @else
            <div wire:init="load" class="py-1">
                <x-sat::skeleton shape="text" class="w-1/2" />
            </div>
        @endif
    @elseif ($variant === 'summary')
    @elseif ($variant === 'header')
        <div class="pb-2 text-sm text-gray-500">{{ $error ?? 'нет данных' }}</div>
    @elseif ($variant === 'cards')
        <x-sat::card :title="$title">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @else
        <x-globas::compact-row label="Название">{{ $error ?? 'нет данных' }}</x-globas::compact-row>
    @endif
</div>
