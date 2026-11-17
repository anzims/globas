@props(['section', 'title' => 'Рекомендованные списки'])

<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($section->items as $list)
            <details class="text-ui-sm">
                <summary class="flex cursor-pointer items-center gap-2">
                    <x-sat::badge :color="$list->color()">{{ $list->typeKey ?? 'Список' }}</x-sat::badge>
                    <span>{{ $list->name ?? 'Без названия' }}</span>
                </summary>

                @if ($list->description)
                    <p class="mt-1 text-ui-xs text-ui-muted">{{ $list->description }}</p>
                @endif

                @if ($list->fields !== [])
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-xs">
                        @foreach ($list->fields as $field)
                            <dt class="text-ui-muted">{{ $field->name }}</dt>
                            <dd>{{ $field->value }}</dd>
                        @endforeach
                    </dl>
                @endif
            </details>
        @empty
            <p class="text-ui-sm text-ui-muted">Списков нет</p>
        @endforelse
    </div>
</x-sat::card>
