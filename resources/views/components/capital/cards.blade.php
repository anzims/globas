@php($latest = $section->latest())

<x-sat::card :title="$title">
    @if ($latest === null)
        <p class="text-sm text-gray-500">Данных нет</p>
    @else
        <div class="grid gap-2">
            <p class="text-gray-800">
                {{ $latest->value }} {{ $latest->currencyCode }}
                @if ($latest->date)<span class="text-xs text-gray-500">· {{ \Anzims\Globas\Support\Format::date($latest->date) }}</span>@endif
            </p>

            <table class="w-full text-xs text-gray-500">
                <tbody>
                    @foreach ($section->items as $entry)
                        <tr class="border-t border-gray-100">
                            <td class="py-0.5">{{ \Anzims\Globas\Support\Format::date($entry->date) }}</td>
                            <td class="py-0.5">{{ $entry->value }} {{ $entry->currencyCode }}</td>
                            <td class="py-0.5">{{ $entry->sourceName }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-sat::card>
