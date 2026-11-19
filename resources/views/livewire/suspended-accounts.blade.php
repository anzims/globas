@php($title = 'Блокировка счетов')
<div>
    @if ($state === 'disabled')
        {{-- Блок выключен в config('globas.blocks.enabled'). --}}
    @elseif ($this->suspendedAccounts)
        <x-globas::suspended-accounts :section="$this->suspendedAccounts" :variant="$variant" :can-refresh="$this->canRefresh()" :refresh-queued="$refreshQueued" />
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
    @elseif ($variant === 'summary')
    @elseif ($variant === 'cards')
        <x-sat::card :title="$title">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @else
        <x-globas::compact-row :label="'Блокировка счетов'">{{ $error ?? 'нет данных' }}</x-globas::compact-row>
    @endif
</div>
