@props([])

{{-- Доска только расставляет блоки: сама ничего не грузит. --}}
<div {{ $attributes->class(['grid gap-4 md:grid-cols-2 xl:grid-cols-3']) }}>
    {{ $slot }}
</div>
