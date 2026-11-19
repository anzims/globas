<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($section->groups as $group)
            <div class="grid gap-1">
                @if ($group->title)
                    <h4 class="text-ui-sm font-medium">{{ $group->title }}</h4>
                @endif

                <ul class="grid gap-1 text-ui-xs">
                    @foreach ($group->items as $item)
                        <li class="criteria-item {{ $item->style !== '' ? $item->style : ($item->detected ? 'text-red-700' : 'text-ui-muted') }}">
                            {{ $item->name ?? $item->commentLine ?? '—' }}
                            @if ($item->comment)
                                <div class="text-ui-xs text-ui-muted">{!! nl2br(e($item->comment)) !!}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-ui-sm text-ui-muted">Отчёт пуст</p>
        @endforelse
    </div>
</x-sat::card>
