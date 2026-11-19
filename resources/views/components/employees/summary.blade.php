@php
    $latest = $section->latest();
    $line = $latest?->number !== null
        ? implode(' · ', array_filter([
            \Anzims\Globas\Support\Format::number($latest->number).' чел.',
            \Anzims\Globas\Support\Format::date($latest->dataDate),
        ]))
        : null;
@endphp

@if ($line !== null)
    <div class="p-3">
        <div class="text-sm text-gray-500">Среднесписочная численность</div>
        <div>{{ $line }}</div>
    </div>
@endif
