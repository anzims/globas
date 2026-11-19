@php
    $stats = $section->statistics();
@endphp

<table class="w-full border-collapse text-xs">
    <thead>
        <tr class="text-gray-400">
            <th class="py-0.5 text-left font-normal">Тип сообщения</th>
            <th class="py-0.5 text-right font-normal">Всего</th>
            <th class="py-0.5 text-right font-normal">За 3 года</th>
            <th class="py-0.5 text-right font-normal">За 12 мес</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($stats['types'] as $type)
            <tr>
                <td class="py-0.5">{{ $type }}</td>
                <td class="py-0.5 text-right">{{ $stats['all'][$type] ?? 0 }}</td>
                <td class="py-0.5 text-right">{{ $stats['three_years'][$type] ?? 0 }}</td>
                <td class="py-0.5 text-right">{{ $stats['twelve_months'][$type] ?? 0 }}</td>
            </tr>
        @endforeach
        <tr class="font-bold">
            <td class="py-0.5">ИТОГО:</td>
            <td class="py-0.5 text-right">{{ $stats['total']['all'] }}</td>
            <td class="py-0.5 text-right">{{ $stats['total']['three_years'] }}</td>
            <td class="py-0.5 text-right">{{ $stats['total']['twelve_months'] }}</td>
        </tr>
    </tbody>
</table>
