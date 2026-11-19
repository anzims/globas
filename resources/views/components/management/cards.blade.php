@php
    $current = $section->current();
    $fromArchive = $current === [];

    // Текущий руководитель из ЕГРЮЛ пуст — показываем данные Credinform.
    if ($current === []) {
        $current = $archive?->currentPeople() ?? [];
    }

    $archiveItems = \Anzims\Globas\Support\ManagementArchiveRows::build($section, $archive);
    $legalForms = app(\Anzims\Globas\Support\LegalForms::class);
    $denied = __('globas::globas.management.access_denied');

    $showNotice = config('globas.blocks.management.no_distribution_notice', true)
        && $section->showsNoDistributionNotice()
        && ! ($fromArchive && $current !== []);
@endphp

@if (! ($section->isEmpty() && ($isEntrepreneur ?? false)))
<x-sat::card :title="$title">
    <div class="grid gap-3">
        @foreach ($current as $person)
            <div class="grid gap-0.5">
                @if ($person->isAccessDenied)
                    <p class="text-ui-sm text-gray-400">{{ $denied }}</p>
                @else
                    <p class="text-ui-sm font-medium">
                        {{ ($person->isCompany ? $person->name : \Anzims\Globas\Support\NameCase::convert($person->name)) ?? 'Не указан' }}
                        @if ($person->isCompany)
                            <x-sat::badge variant="soft" color="neutral">ЮЛ</x-sat::badge>
                        @endif
                    </p>
                    <p class="text-ui-xs text-ui-muted">
                        @if ($person->position !== null && trim($person->position) !== '')
                            {{ mb_strtolower($person->position) }}
                        @endif
                        @if ($period = \Anzims\Globas\Support\Format::period($person->beginDate, $person->endDate))
                            {{ $period }}
                        @endif
                        @if ($person->taxNumber)
                            · ИНН {{ $person->taxNumber }}
                        @endif
                    </p>
                @endif
            </div>
        @endforeach

        @if ($showNotice)
            <p class="text-ui-sm text-gray-400">{{ __('globas::globas.management.no_distribution') }}</p>
        @endif

        @if ($archiveItems !== [])
            <details>
                <summary class="cursor-pointer text-ui-sm text-ui-muted">Архив изменений руководителей</summary>

                <div class="mt-2 grid gap-3">
                    @foreach ($archiveItems as $row)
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
                        <div class="grid gap-0.5">
                            @if ($row['denied'])
                                <p class="text-ui-sm text-gray-400">{{ $denied }}</p>
                            @else
                                <p class="text-ui-sm">
                                    <span class="font-bold">{{ $name ?? 'Не указан' }}</span>
                                    {{ mb_strtolower($row['position'] ?? 'должность не указана') }}
                                    @if ($period){{ $period }}@endif
                                    @if ($row['tax'])· ИНН {{ $row['tax'] }}@endif
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</x-sat::card>
@endif
