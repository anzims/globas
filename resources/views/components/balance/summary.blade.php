@php
    $latest = $section->latest();
@endphp

@if ($latest !== null)
    <div class="p-3">
        <div class="text-sm text-gray-500">Финансы</div>

        @if ($latest->revenue !== null)
            <div>
                <div class="text-xs text-gray-500">Выручка</div>
                <span class="text-xs text-gray-500">{{ $latest->year }}</span>
                <span class="text-xs">{{ \Anzims\Globas\Support\Format::money($latest->revenue) }}</span>
            </div>
        @endif

        @if ($latest->profit !== null)
            <div class="mt-1">
                <div class="text-xs text-gray-500">Чистая прибыль</div>
                <span class="text-xs text-gray-500">{{ $latest->year }}</span>
                <span class="text-xs">{{ \Anzims\Globas\Support\Format::money($latest->profit) }}</span>
            </div>
        @endif

        @if ($latest->fixedAssets !== null)
            <div class="mt-1">
                <div class="text-xs text-gray-500">Основные средства</div>
                <span class="text-xs text-gray-500">{{ $latest->year }}</span>
                <span class="text-xs">{{ \Anzims\Globas\Support\Format::money($latest->fixedAssets) }}</span>
            </div>
        @endif
    </div>
@endif
