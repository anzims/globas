@props(['header' => null, 'rows' => null, 'aside' => null])

{{-- Только раскладка: ничего не грузит. --}}
<div {{ $attributes->class(['mx-auto max-w-7xl text-sm']) }}>
    <div class="mt-4 grid grid-cols-12 border-t-2 border-black/10">
        @if ($header)
            <div class="col-span-12">{{ $header }}</div>
        @endif

        <div class="col-span-10">
            {{ $rows }}
        </div>

        <div class="col-span-2 content-start border-l-2 border-black/10">
            {{ $aside }}
        </div>
    </div>
</div>
