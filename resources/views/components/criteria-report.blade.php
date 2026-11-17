@props(['section', 'title' => 'Критерии ФНС'])

<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($section->groups as $group)
            <div class="grid gap-1">
                @if ($group->title)
                    <h4 class="text-ui-sm font-medium">{{ $group->title }}</h4>
                @endif

                <ul class="grid gap-1 text-ui-xs">
                    @foreach ($group->items as $item)
                        <li class="{{ $item->detected ? 'text-red-700' : 'text-ui-muted' }}">
                            {{ $item->name ?? '—' }}
                            @if ($item->comment)
                                — {{ $item->comment }}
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
