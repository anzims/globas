@props(['section', 'title' => 'Бухгалтерская отчётность'])

<x-sat::card :title="$title">
    @if ($section->isEmpty())
        <p class="text-ui-sm text-ui-muted">Отчётность не найдена</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-ui-sm">
                <thead>
                    <tr class="text-left text-ui-xs text-ui-muted">
                        <th class="py-1 pr-3">Год</th>
                        <th class="py-1 pr-3">Выручка</th>
                        <th class="py-1 pr-3">Чистая прибыль</th>
                        <th class="py-1">Основные средства</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($section->items as $entry)
                        <tr class="border-t border-ui-border">
                            <td class="py-1 pr-3">{{ $entry->year ?? '—' }}</td>
                            <td class="py-1 pr-3">{{ $entry->revenue?->short() ?? '—' }}</td>
                            <td class="py-1 pr-3 {{ $entry->profit?->isNegative() ? 'text-red-700' : '' }}">
                                {{ $entry->profit?->short() ?? '—' }}
                            </td>
                            <td class="py-1">{{ $entry->fixedAssets?->short() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-sat::card>
