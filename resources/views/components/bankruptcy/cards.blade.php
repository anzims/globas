<x-sat::card :title="$title">
    <div x-data="{ tab: 'efrsb' }">
        <div class="flex flex-wrap items-center gap-3 text-ui-sm">
            <button
                type="button"
                class="cursor-pointer"
                x-on:click="tab = 'efrsb'"
                x-bind:class="tab === 'efrsb' ? 'font-medium text-gray-800' : 'text-ui-muted underline underline-offset-2'"
            >ЕФРСБ / Федресурс</button>

            <button
                type="button"
                class="cursor-pointer"
                wire:click="loadKommersant"
                x-on:click="tab = 'kommersant'"
                x-bind:class="tab === 'kommersant' ? 'font-medium text-gray-800' : 'text-ui-muted underline underline-offset-2'"
            >Коммерсантъ</button>
        </div>

        <div x-show="tab === 'efrsb'">
            <div class="mt-2 text-ui-sm text-gray-700">{{ $section->line() }}</div>
            @include('globas::components.bankruptcy.rows', ['section' => $section])
        </div>

        <div x-show="tab === 'kommersant'">
            @if ($kommersantState === 'error')
                <p class="mt-2 text-ui-sm text-ui-muted">{{ $kommersantError ?? 'Не удалось загрузить' }}</p>
            @elseif ($kommersant !== null)
                <div class="mt-2 text-ui-sm text-gray-700">{{ $kommersant->line() }}</div>
                @include('globas::components.bankruptcy.rows', ['section' => $kommersant])
            @else
                <p class="mt-2 text-ui-sm text-ui-muted">
                    <button type="button" wire:click="loadKommersant" class="text-ui-accent underline underline-offset-2">
                        Показать сообщения «Коммерсантъ»
                    </button>
                </p>
            @endif
        </div>
    </div>
</x-sat::card>
