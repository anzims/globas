<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Регламентная проверка</th>
            <td class="py-0.5 align-top text-gray-700">
                @forelse ($section->groups as $group)
                    <details class="py-0.5">
                        @if ($group->title)
                            <summary class="link-dotted cursor-pointer font-bold">{{ $group->title }}</summary>
                        @endif

                        <ul class="list-disc pl-4">
                            @foreach ($group->items as $item)
                                <li class="criteria-item {{ $item->style }}">
                                    {{ $item->name ?? $item->commentLine ?? '—' }}

                                    @if ($item->comment)
                                        <div class="text-sm text-gray-500">{!! nl2br(e($item->comment)) !!}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @empty
                    нет данных
                @endforelse
            </td>
        </tr>
    </tbody>
</table>
