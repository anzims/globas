@php($title = 'Приостановления по счетам')
<div>
    @if ($state === 'disabled')
        {{-- Блок выключен в config('globas.blocks.enabled'). --}}
    @elseif ($state === 'ready' && $this->suspendedAccounts)
        <x-globas::suspended-accounts
            :section="$this->suspendedAccounts"
            :can-refresh="$this->canRefresh()"
            :refresh-queued="$refreshQueued"
        />
    @elseif ($state === 'error')
        <x-sat::card :title="$title">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @elseif ($state === 'empty')
        <x-sat::card :title="$title">
            <p class="text-ui-sm text-ui-muted">{{ $error ?? 'Сведений нет' }}</p>
        </x-sat::card>
    @else
        <x-sat::card :title="$title">
            <div wire:init="load" class="grid gap-2">
                <x-sat::skeleton shape="text" class="w-1/2" />
                <x-sat::skeleton shape="text" class="w-1/3" />
            </div>
        </x-sat::card>
    @endif
</div>
