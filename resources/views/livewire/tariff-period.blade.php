<x-sat::card title="Тарифный период" description="Какие компании уже запрошены в текущем периоде">
    <form wire:submit="check" class="flex flex-wrap items-end gap-3">
        <div class="grid gap-1">
            <label for="globas-tariff-inn" class="text-sm text-gray-500">ИНН или ОГРН</label>
            <input
                id="globas-tariff-inn"
                type="text"
                wire:model="inn"
                inputmode="numeric"
                autocomplete="off"
                class="w-64 rounded-ui-md border border-black/15 bg-white px-3 py-1.5 text-sm text-gray-800 focus:border-ui-accent focus:outline-none"
            >
        </div>

        <x-sat::button type="submit" size="sm" wire:loading.attr="disabled">Проверить</x-sat::button>
    </form>

    @if ($state === 'error')
        <p class="mt-3 text-ui-sm text-red-700">{{ $error }}</p>
    @elseif ($state === 'not_found')
        <p class="mt-3 text-ui-sm text-ui-muted">
            Компания не найдена{{ $error ? ': '.$error : '.' }}
        </p>
    @elseif ($state === 'found')
        <div class="mt-3 grid gap-1 text-ui-sm">
            <p class="{{ $included ? 'text-green-700' : 'text-ui-muted' }}">
                {{ $companyName ?? 'Компания' }} —
                {{ $included ? 'есть в тарифном периоде: запрос не тарифицируется' : 'нет в тарифном периоде: первый запрос спишет объект' }}
            </p>

            <p class="text-ui-xs text-ui-muted">
                Компаний в текущем периоде: {{ $companiesCount }}.
                API отдаёт только список уже запрошенных компаний, без дат запроса.
            </p>
        </div>
    @endif
</x-sat::card>
