@props(['section', 'title' => 'Подписка'])

<x-sat::card :title="$title">
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
        <dt class="text-ui-muted">Осталось запросов</dt>
        <dd>{{ \Anzims\Globas\Support\Format::number($section->objectsRemaining) }}</dd>

        @if ($section->tariffName)
            <dt class="text-ui-muted">Тариф</dt>
            <dd>{{ $section->tariffName }}</dd>
        @endif

        @if ($section->validUntil)
            <dt class="text-ui-muted">Действует до</dt>
            <dd>{{ \Anzims\Globas\Support\Format::date($section->validUntil) }}</dd>
        @endif
    </dl>
</x-sat::card>
