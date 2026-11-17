@props(['section', 'title' => 'Приостановления по счетам'])

<x-sat::card :title="$title">
    @if ($section->isEmpty())
        <p class="text-ui-sm text-ui-muted">Решений о приостановлении нет</p>
    @else
        <div class="grid gap-2">
            <p class="text-ui-sm">Решений: {{ count($section->decisions) }}.</p>

            <ul class="grid gap-1 text-ui-xs text-ui-muted">
                @foreach ($section->decisions as $decision)
                    <li>
                        {{ \Anzims\Globas\Support\Format::date($decision->decisionDate) }}
                        @if ($decision->number)
                            · № {{ $decision->number }}
                        @endif
                        @if ($decision->bankName)
                            · {{ $decision->bankName }}
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($section->lastUpdateDate)
                <p class="text-ui-xs text-ui-muted">
                    Данные обновлены {{ \Anzims\Globas\Support\Format::date($section->lastUpdateDate) }}
                </p>
            @endif
        </div>
    @endif
</x-sat::card>
