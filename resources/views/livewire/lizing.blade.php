@php($title = 'Лизинг')
<div>
    @if ($state === 'disabled')
        {{-- Блок выключен в config('globas.blocks.enabled'). --}}
    @elseif ($state === 'ready' && $this->leasing)
        <x-globas::lizing :section="$this->leasing" :full-text="$this->fullText" />
    @elseif ($state === 'error')
        <x-sat::card :title="$title">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />
        </x-sat::card>
    @elseif ($state === 'empty')
        <x-sat::card :title="$title">
            <p class="text-ui-sm text-ui-muted">{{ $error ?? 'Сообщений о лизинге нет' }}</p>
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
