@php($periods = ['day' => 'День', 'week' => 'Неделя', 'month' => 'Месяц'])

<x-sat::card title="Заказы" description="Справки и отчёты тарифицируются отдельно">
    <x-slot:headerActions>
        <div class="flex flex-wrap items-center gap-1">
            @foreach ($periods as $value => $label)
                <x-sat::button
                    type="button"
                    size="sm"
                    :variant="$period === $value ? 'solid' : 'outline'"
                    wire:click="setPeriod('{{ $value }}')"
                    wire:loading.attr="disabled"
                >{{ $label }}</x-sat::button>
            @endforeach
        </div>
    </x-slot:headerActions>

    @if ($error)
        <p class="text-ui-sm text-red-700">{{ $error }}</p>
    @elseif ($this->orders === null)
        <div wire:init="load" class="grid gap-2">
            <x-sat::skeleton shape="text" class="w-1/2" />
            <x-sat::skeleton shape="text" class="w-1/3" />
        </div>
    @elseif ($this->orders->isEmpty())
        <p class="text-ui-sm text-ui-muted">Заказов за период нет</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-ui-sm">
                <thead>
                    <tr class="text-left text-ui-xs text-ui-muted">
                        <th class="py-1 pr-3">Тип</th>
                        <th class="py-1 pr-3">Статус</th>
                        <th class="py-1 pr-3">Дата</th>
                        <th class="py-1">Компания</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->orders->items as $order)
                        <tr class="border-t border-ui-border">
                            <td class="py-1 pr-3">{{ $order->typeLabel() }}</td>
                            <td class="py-1 pr-3 {{ $order->status->isFinished() ? 'text-ui-muted' : '' }}">{{ $order->statusLabel() }}</td>
                            <td class="py-1 pr-3 whitespace-nowrap">{{ $order->placedAtLabel() ?? '—' }}</td>
                            <td class="py-1 font-mono text-ui-xs">{{ $order->companyId ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="mt-2 text-ui-xs text-ui-muted">Всего за период: {{ $this->orders->count() }}</p>
        </div>
    @endif

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <x-sat::button type="button" size="sm" variant="outline" wire:click="refresh" wire:loading.attr="disabled">
            Обновить
        </x-sat::button>

        @if ($refreshed)
            <span class="text-xs text-gray-500">Список обновлён</span>
        @endif
    </div>
</x-sat::card>
