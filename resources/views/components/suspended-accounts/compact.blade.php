@php($statusClass = $section->statusClass())

<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Блокировка счетов</th>
            <td class="py-0.5 align-top text-gray-700">
                @if ($section->isEmpty())
                    <div class="px-1 {{ $statusClass }}">
                        нет данных
                        @if ($canRefresh)
                            <span class="link-dotted cursor-pointer" wire:click="refresh">обновить</span>
                            @if ($refreshQueued)
                                <span class="text-xs text-gray-500">— обновление поставлено в очередь</span>
                            @endif
                        @endif
                    </div>
                @elseif (! $section->hasDecisions())
                    <div class="px-1 {{ $statusClass }}">
                        На {{ \Anzims\Globas\Support\Format::date($section->lastUpdateDate) ?? 'дату обновления' }}
                        решения ФНС о приостановлении операций по счетам отсутствуют.
                        @if ($section->isStale())
                            Данные сервиса Globas обновлены {{ $section->updatedAt() }}.
                            Обновление за {{ \Carbon\CarbonImmutable::now()->format('d.m.Y') }} ожидается.
                            @if ($canRefresh)
                                <span class="link-dotted cursor-pointer" wire:click="refresh">обновить</span>
                                @if ($refreshQueued)
                                    <span class="text-xs text-gray-500">— обновление поставлено в очередь</span>
                                @endif
                            @endif
                        @endif
                    </div>
                @else
                    <div class="px-1 {{ $statusClass }}">
                        На {{ \Anzims\Globas\Support\Format::date($section->lastUpdateDate) ?? 'дату обновления' }}
                        имеются решения ФНС о приостановлении операций по счетам ({{ count($section->decisions) }}).
                        @if ($section->updatedAt())
                            Данные сервиса Globas обновлены {{ $section->updatedAt() }}.
                        @endif
                        @if ($canRefresh && $section->isStale())
                            <span class="link-dotted cursor-pointer" wire:click="refresh">обновить</span>
                            @if ($refreshQueued)
                                <span class="text-xs text-gray-500">— обновление поставлено в очередь</span>
                            @endif
                        @endif
                    </div>

                    @foreach ($section->decisions as $decision)
                        <div class="py-0.5">
                            @if ($decision->label())
                                <div class="font-bold">{{ $decision->label() }}</div>
                            @endif
                            @if ($decision->basis)
                                <div class="text-xs italic text-gray-400">{{ $decision->basis }}</div>
                            @endif
                            @if ($decision->placedAt)
                                <div class="text-xs italic text-gray-400">Дата размещения информации в сервисе ФНС: {{ $decision->placedAt->format('d.m.Y H:i') }} (Мск)</div>
                            @endif
                        </div>
                    @endforeach
                @endif
            </td>
        </tr>
    </tbody>
</table>
