@props(['section', 'title' => 'Среднесписочная численность'])

@php
    $latest = $section->latest();
@endphp

<x-sat::card :title="$title">
    @if ($latest !== null && $latest->number !== null)
        <div class="grid gap-1">
            <p class="text-2xl font-semibold">
                {{ \Anzims\Globas\Support\Format::number($latest->number) }}
                <span class="text-ui-sm font-normal text-ui-muted">чел.</span>
            </p>
            <p class="text-ui-xs text-ui-muted">
                {{ \Anzims\Globas\Support\Format::date($latest->dataDate) }}
                @if ($latest->source)
                    · {{ $latest->source }}
                @endif
            </p>
        </div>
    @else
        <p class="text-ui-sm text-ui-muted">ССЧ не указана</p>
    @endif
</x-sat::card>
