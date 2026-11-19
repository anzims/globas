@php($latest = $section->latest())

<x-globas::compact-row label="Баланс">
    @if ($latest === null)
        нет данных
    @else
        {{ $latest->year }}: выручка {{ $latest->revenue?->short() ?? '—' }}
        · прибыль {{ $latest->profit?->short() ?? '—' }}
        · ОС {{ $latest->fixedAssets?->short() ?? '—' }}
    @endif
</x-globas::compact-row>
