<div class="grid gap-1 p-3 text-sm">
    @if ($basic?->status)
        @php
            $statusDate = $basic->liquidationDate ?? $basic->statusDate;
        @endphp
        <div class="{{ $basic->status === 'Действующее' ? 'bg-green-100 text-green-900' : 'bg-red-600 text-white' }} px-1 py-0.5">
            {{ $basic->status }}
            @if ($statusDate)
                {{ $basic->liquidationDate ? \Anzims\Globas\Support\Format::date($statusDate) : 'с '.\Anzims\Globas\Support\Format::date($statusDate) }}
            @endif
        </div>
    @endif

    @if ($basic?->foundationDate)
        @php
            $registration = \Anzims\Globas\Support\Format::date($basic->foundationDate);
            $lifetime = \Anzims\Globas\Support\Format::lifetime($basic->foundationDate);

            if ($lifetime !== null) {
                $registration .= ' | '.$lifetime;
            }
        @endphp
        <div class="text-sm text-gray-500">Зарегистрирована</div>
        <div>{{ $registration }}</div>
    @endif
</div>
