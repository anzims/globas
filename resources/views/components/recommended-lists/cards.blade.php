@php
    $linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class);
@endphp

<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($section->items as $list)
            @php
                $listTitle = $list->name ?? $list->typeKey ?? 'список';
                $url = $linkResolver->listUrl($list->typeKey, $list->name);
            @endphp

            @if ($list->rows !== [])
                <details class="text-ui-sm">
                    <summary class="flex cursor-pointer items-center gap-2">
                        <x-sat::badge :color="$list->color()">{{ $list->typeKey ?? 'Список' }}</x-sat::badge>
                        <span>{{ $listTitle }}</span>
                    </summary>

                    @if ($list->description)
                        <p class="mt-1 text-ui-xs text-ui-muted">{{ $list->description }}</p>
                    @endif

                    <div class="mt-2 grid gap-2">
                        @foreach ($list->rows as $row)
                            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-xs">
                                @foreach ($row->fields as $field)
                                    <dt class="text-ui-muted">{{ $field->name }}</dt>
                                    <dd>{{ $field->value }}</dd>
                                @endforeach
                            </dl>
                        @endforeach
                    </div>
                </details>
            @else
                <div class="text-ui-sm">
                    @if ($url !== null && ! $plain)
                        <a href="{{ $url }}" class="link">{{ $listTitle }}</a>
                    @else
                        {{ $listTitle }}
                    @endif
                </div>
            @endif
        @empty
            <p class="text-ui-sm text-ui-muted">Не включена в списки</p>
        @endforelse
    </div>
</x-sat::card>
