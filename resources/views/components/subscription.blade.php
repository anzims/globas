@props(['section', 'title' => 'Подписка', 'refreshed' => false])

<x-sat::card :title="$title" description="Состояние учётной записи Глобас — не данные компании">
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
        <dt class="text-ui-muted">Тариф</dt>
        <dd>{{ $section->tariffName ?? '—' }}</dd>

        <dt class="text-ui-muted">Статус</dt>
        <dd>{{ $section->statusLabel() }}</dd>

        @if ($section->subscriptionStart && $section->subscriptionEnd)
            <dt class="text-ui-muted">Подписка</dt>
            <dd>
                {{ \Anzims\Globas\Support\Format::date($section->subscriptionStart) }}
                — {{ \Anzims\Globas\Support\Format::date($section->subscriptionEnd) }}
            </dd>
        @endif

        @if ($section->tariffPeriodStart && $section->tariffPeriodEnd)
            <dt class="text-ui-muted">Тарифный период</dt>
            <dd>
                {{ \Anzims\Globas\Support\Format::date($section->tariffPeriodStart) }}
                — {{ \Anzims\Globas\Support\Format::date($section->tariffPeriodEnd) }}
            </dd>
        @endif

        @if ($section->monthCount !== null)
            <dt class="text-ui-muted">Срок тарифа</dt>
            <dd>{{ $section->monthCount }} мес.</dd>
        @endif

        <dt class="text-ui-muted">Остаток объектов</dt>
        <dd>{{ $section->objectsLabel() ?? '—' }}</dd>

        @if ($section->companiesMonitoringRemaining !== null)
            <dt class="text-ui-muted">Мониторинг компаний</dt>
            <dd>
                {{ \Anzims\Globas\Support\Format::number($section->companiesMonitoringRemaining) }}
                @if ($section->companiesMonitoring !== null)
                    из {{ \Anzims\Globas\Support\Format::number($section->companiesMonitoring) }}
                @endif
            </dd>
        @endif
    </dl>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <x-sat::button type="button" size="sm" variant="outline" wire:click="refresh" wire:loading.attr="disabled">
            Обновить
        </x-sat::button>

        @if ($refreshed)
            <span class="text-xs text-gray-500">Данные обновлены</span>
        @endif
    </div>
</x-sat::card>
