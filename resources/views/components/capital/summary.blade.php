@php
    $latest = $section->latest();
@endphp

@if ($latest?->value !== null)
    <div class="p-3">
        <div class="text-sm text-gray-500">Уставный капитал</div>
        <div>
            @if ($latest->date)
                <span class="text-gray-500">{{ \Anzims\Globas\Support\Format::date($latest->date) }}</span>
            @endif
            {{ $latest->value }}{{ $latest->currencyCode }}
        </div>
    </div>
@endif
