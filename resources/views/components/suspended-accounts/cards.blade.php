@php($statusClass = $section->statusClass())

<x-sat::card :title="$title">
    @if ($section->isEmpty())
        <p class="px-1 {{ $statusClass }}">Нет данных</p>
    @elseif (! $section->hasDecisions())
        <div class="px-1 {{ $statusClass }}">
            На {{ \Anzims\Globas\Support\Format::date($section->lastUpdateDate) ?? 'дату обновления' }}
            решения ФНС о приостановлении операций по счетам отсутствуют.
            @if ($section->isStale())
                Данные сервиса Globas обновлены {{ $section->updatedAt() }}.
                Обновление за {{ \Carbon\CarbonImmutable::now()->format('d.m.Y') }} ожидается.
            @endif
        </div>
    @else
        <div class="grid gap-2">
            <p class="px-1 {{ $statusClass }}">
                На {{ \Anzims\Globas\Support\Format::date($section->lastUpdateDate) ?? 'дату обновления' }}
                имеются решения ФНС о приостановлении операций по счетам ({{ count($section->decisions) }}).
                @if ($section->updatedAt())
                    Данные сервиса Globas обновлены {{ $section->updatedAt() }}.
                @endif
            </p>

            <ul class="grid gap-2 text-sm text-gray-700">
                @foreach ($section->decisions as $decision)
                    <li class="grid gap-0.5">
                        @if ($decision->label())
                            <span class="font-bold">{{ $decision->label() }}</span>
                        @endif
                        @if ($decision->basis)
                            <span class="text-xs italic text-gray-400">{{ $decision->basis }}</span>
                        @endif
                        @if ($decision->placedAt)
                            <span class="text-xs italic text-gray-400">Дата размещения информации в сервисе ФНС: {{ $decision->placedAt->format('d.m.Y H:i') }} (Мск)</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($canRefresh && ($section->isEmpty() || $section->isStale()))
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-sat::button type="button" size="sm" variant="outline" wire:click="refresh">Обновить справку</x-sat::button>

            @if ($refreshQueued)
                <span class="text-xs text-gray-500">Обновление поставлено в очередь</span>
            @endif
        </div>
    @endif
</x-sat::card>
