@php
    $latest = $section->latest();
    $line = $latest?->value !== null
        ? trim(implode(' ', array_filter([
            \Anzims\Globas\Support\Format::date($latest->date),
            $latest->value.$latest->currencyCode,
        ])))
        : 'нет данных';
@endphp

<x-globas::compact-row label="Уставный капитал" :value="$line" />
