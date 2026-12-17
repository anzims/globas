<x-globas::compact-row label="Адрес">
    @if ($section->isEmpty())
        <div class="px-1">нет данных</div>
    @else
        <div class="grid gap-1">
            @foreach ($section->items as $address)
                <div class="px-1 {{ $address->style() }}">
                    @if ($address->addressType)
                        <div class="text-xs text-gray-400">{{ $address->addressType }}</div>
                    @endif
                    <div>{{ $address->line() }}@if ($address->updateLine()) <span class="text-xs text-gray-400">{{ $address->updateLine() }}</span>@endif<x-globas::addresses.map-link :address="$address" /></div>
                    @if ($address->falseLine())
                        <div class="text-xs">{{ $address->falseLine() }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-globas::compact-row>
