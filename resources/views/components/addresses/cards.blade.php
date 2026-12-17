<x-sat::card :title="$title">
    <div class="grid gap-2 text-sm">
        @forelse ($section->items as $address)
            <div class="grid gap-0.5 px-1 {{ $address->style() }}">
                @if ($address->addressType)
                    <p class="text-xs text-gray-400">{{ $address->addressType }}</p>
                @endif

                <p @class(['text-gray-800' => ! $address->isFalse()])>{{ $address->line() }}@if ($address->updateLine()) <span class="text-xs text-gray-400">{{ $address->updateLine() }}</span>@endif<x-globas::addresses.map-link :address="$address" /></p>

                @if ($address->falseLine())
                    <p class="text-xs">{{ $address->falseLine() }}</p>
                @endif
            </div>
        @empty
            <p class="text-sm text-gray-500">Нет данных</p>
        @endforelse
    </div>
</x-sat::card>
