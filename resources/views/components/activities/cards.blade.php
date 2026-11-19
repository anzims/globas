<x-sat::card :title="$title">
    <div class="grid gap-2 text-sm">
        @php($main = $section->main())

        @if ($main)
            <p class="text-gray-800">
                <span class="text-gray-500">Основная:</span>
                {{ $main->industry ?? $main->name ?? '—' }}
                @if ($main->code)<span class="text-xs text-gray-500">· ОКВЭД {{ $main->code }}</span>@endif
            </p>
        @endif

        @forelse ($section->items as $activity)
            @continue($activity->isMain)
            <p class="text-gray-700">{{ $activity->industry ?? $activity->name ?? '—' }}</p>
        @empty
            <p class="text-sm text-gray-500">Виды деятельности не указаны</p>
        @endforelse
    </div>
</x-sat::card>
