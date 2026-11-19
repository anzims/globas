@php
    $linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class);
@endphp

<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Списки</th>
            <td class="py-0.5 align-top text-gray-700">
                @forelse ($section->items as $list)
                    @php
                        $title = $list->name ?? $list->typeKey ?? 'список';
                        $url = $linkResolver->listUrl($list->typeKey, $list->name);
                    @endphp

                    @if ($list->rows !== [])
                        <details class="py-0.5">
                            <summary class="link-dotted cursor-pointer {{ $list->style }}">
                                {{ $title }}
                            </summary>

                            @if ($list->description)
                                <p class="py-0.5 text-xs italic text-gray-500">{{ $list->description }}</p>
                            @endif

                            @foreach ($list->rows as $row)
                                <div class="border-t border-black/10 py-0.5 text-xs">
                                    @foreach ($row->fields as $field)
                                        <div>
                                            <span class="text-gray-500">{{ $field->name }}:</span>
                                            {{ $field->value }}
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </details>
                    @else
                        <div class="py-0.5">
                            @if ($url !== null && ! $plain)
                                <a href="{{ $url }}" class="text-ui-accent underline underline-offset-2">{{ $title }}</a>
                            @else
                                {{ $title }}
                            @endif
                        </div>
                    @endif
                @empty
                    Не включена в списки
                @endforelse
            </td>
        </tr>
    </tbody>
</table>
