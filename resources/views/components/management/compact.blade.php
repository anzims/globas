@php
    $people = $section->current();
    $fromArchive = $people === [];

    // Текущий руководитель из ЕГРЮЛ пуст — показываем данные Credinform.
    if ($people === []) {
        $people = $archive?->currentPeople() ?? [];
    }

    $denied = __('globas::globas.management.access_denied');
    $legalForms = app(\Anzims\Globas\Support\LegalForms::class);

    $archiveRows = \Anzims\Globas\Support\ManagementArchiveRows::build($section, $archive);

    $showNotice = config('globas.blocks.management.no_distribution_notice', true)
        && $section->showsNoDistributionNotice()
        && ! ($fromArchive && $people !== []);
@endphp

@if (! ($section->isEmpty() && ($isEntrepreneur ?? false)))
<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Руководитель</th>
            <td class="py-0.5 align-top text-gray-700">
                @foreach ($people as $person)
                    <div class="py-0.5">
                        @if ($person->isAccessDenied)
                            {{ $denied }}
                        @else
                            <span class="font-bold">{{ ($person->isCompany ? $person->name : \Anzims\Globas\Support\NameCase::convert($person->name)) ?? 'Не указан' }}</span>
                            @if ($person->position !== null && trim($person->position) !== '')
                                {{ mb_strtolower($person->position) }}
                            @endif
                            @if ($person->beginDate)
                                с {{ \Anzims\Globas\Support\Format::date($person->beginDate) }}
                            @endif
                        @endif
                    </div>
                @endforeach

                @if ($showNotice)
                    <div class="text-gray-400">{{ __('globas::globas.management.no_distribution') }}</div>
                @endif

                @if ($archiveRows !== [])
                    <details class="mt-1">
                        <summary class="link-dotted cursor-pointer">Архив изменений руководителей</summary>

                        @foreach ($archiveRows as $row)
                            @php
                                if ($row['denied']) {
                                    $name = null;
                                } else {
                                    $name = $row['isCompany']
                                        ? $legalForms->normalize((string) $row['name'])->shortName
                                        : \Anzims\Globas\Support\NameCase::convert($row['name']);
                                }
                                $period = \Anzims\Globas\Support\Format::period($row['begin'], $row['end']);
                            @endphp
                            <div class="py-0.5 text-gray-600">
                                @if ($row['denied'])
                                    {{ $denied }}
                                @else
                                    <span class="font-bold">{{ $name ?? 'Не указан' }}</span>
                                    {{ mb_strtolower($row['position'] ?? 'должность не указана') }}
                                    @if ($period){{ $period }}@endif
                                    @if ($row['tax'])
                                        <span class="text-gray-500">(ИНН {{ $row['tax'] }})</span>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </details>
                @endif
            </td>
        </tr>
    </tbody>
</table>
@endif
