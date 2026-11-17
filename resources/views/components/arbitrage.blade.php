@props(['section', 'title' => 'Арбитраж'])

@php
    $defendant = $section->asDefendant();
    $bankruptcy = $section->bankruptcy();
@endphp

<x-sat::card :title="$title">
    @if ($section->isEmpty())
        <p class="text-ui-sm text-ui-muted">Дел нет</p>
    @else
        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
            <dt class="text-ui-muted">Ответчик</dt>
            <dd>
                {{ $defendant['count'] }} дел на
                {{ \Anzims\Globas\Support\Format::number($defendant['sum']) }} ₽
            </dd>

            <dt class="text-ui-muted">Банкротство</dt>
            <dd>{{ $bankruptcy['count'] }} дел</dd>
        </dl>
    @endif
</x-sat::card>
