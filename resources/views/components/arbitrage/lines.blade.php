@php
    $nowYear = \Carbon\CarbonImmutable::now()->year;
    $yearFrom = $nowYear - 3;

    $defendant = array_values(array_filter($section->items, fn ($row) => $row->side === 'В качестве ответчика'));

    $sumOf = fn (array $rows): array => [
        'count' => (int) array_sum(array_map(fn ($row) => $row->count ?? 0, $rows)),
        'sum' => (float) array_sum(array_map(fn ($row) => $row->sum ?? 0.0, $rows)),
    ];

    $thisYear = $sumOf(array_values(array_filter($defendant, fn ($row) => $row->year === $nowYear)));
    $previous = $sumOf(array_values(array_filter($defendant, fn ($row) => $row->year !== null
        && $row->year >= $yearFrom && $row->year < $nowYear)));
    $all = $sumOf($defendant);

    $bankrot = array_values(array_filter($defendant, fn ($row) => $row->caseType === 'О несостоятельности (банкротстве) организаций и граждан'));
    $bankrotPrevious = $sumOf(array_values(array_filter($bankrot, fn ($row) => $row->year !== null
        && $row->year >= $yearFrom && $row->year < $nowYear)));
    $bankrotActive = $sumOf(array_values(array_filter($bankrot, fn ($row) => in_array($row->outcome, [
        'Исход дела не определён', 'Обжалуется', 'Рассматривается',
    ], true))));
    $bankrotAll = $sumOf($bankrot);

    $money = function (float $sum): string {
        $ranked = \Anzims\Globas\Support\Format::rank($sum);

        return $ranked['value'].$ranked['rank'].' р.';
    };

    $parts = [];
    if ($thisYear['count'] > 0) {
        $parts[] = 'в текущем году дел '.$thisYear['count'].($thisYear['sum'] > 0 ? ' на сумму '.$money($thisYear['sum']) : '.');
    }
    if ($previous['count'] > 0) {
        $parts[] = 'за 3 предшествующих года дел '.$previous['count'].($previous['sum'] > 0 ? ' на сумму '.$money($previous['sum']) : '.');
    }
    if ($bankrotPrevious['count'] > 0) {
        $parts[] = 'C '.$yearFrom.' года связанных с проведением процедуры банкротства '.$bankrotPrevious['count']
            .($bankrotPrevious['sum'] > 0 ? ' на сумму '.$money($bankrotPrevious['sum']) : '.');
    }
    if ($bankrotActive['count'] > 0) {
        $parts[] = ', активных '.$bankrotActive['count']
            .($bankrotActive['sum'] > 0 ? ' на сумму '.$money($bankrotActive['sum']) : '.');
    }

    // Каскад классов как в lara11: красный по умолчанию, жёлтый при делах за прошлые годы.
    $recentClass = 'bg-red-600 text-white';
    if ($previous['count'] > 0) {
        $recentClass = 'bg-yellow-500 text-white';
    }
    if ($thisYear['count'] === 0 && $previous['count'] === 0) {
        $recentClass = 'bg-green-100 text-green-900';
    }

    $allClass = 'bg-yellow-500 text-white';
    $allText = 'За все время в качестве ответчика арбитражных дел '.$all['count'].' на сумму '.$money($all['sum']);
    if ($bankrotAll['count'] > 0) {
        $allClass = 'bg-yellow-700 text-white';
        $allText .= ', из них связанных с проведением процедуры банкротства '.$bankrotAll['count']
            .' на сумму '.$money($bankrotAll['sum']);
    }
@endphp

@if ($section->isEmpty())
    <div class="text-green-600">Данные об арбитражных делах отсутствуют</div>
@elseif ($all['count'] === 0)
    <div class="px-1 bg-green-100 text-green-900">Арбитражные дела отсутствуют</div>
@elseif ($thisYear['count'] === 0 && $previous['count'] === 0)
    <div class="px-1 {{ $recentClass }}">Арбитражных дел в этом и трех предыдущих годах нет</div>
    <div class="px-1 {{ $allClass }}">{{ $allText }}</div>
@else
    <div class="px-1 {{ $recentClass }}">
        Является ответчиком в арбитражных делах: {{ implode(' ', $parts) }}
    </div>
    <div class="px-1 {{ $allClass }}">{{ $allText }}</div>
@endif
