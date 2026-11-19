@php
    $latest = $section->latest();
    $line = $latest?->number !== null
        ? implode(' · ', array_filter([
            \Anzims\Globas\Support\Format::number($latest->number).' чел.',
            \Anzims\Globas\Support\Format::date($latest->dataDate),
        ]))
        : 'нет данных';
@endphp

<x-globas::compact-row label="ССЧ" :value="$line" />
