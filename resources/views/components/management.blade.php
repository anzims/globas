@props(['section', 'title' => 'Руководство'])

@php
    $current = $section->current();
    $archive = $section->archive();
@endphp

<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($current as $person)
            <div class="grid gap-0.5">
                <p class="text-ui-sm font-medium">
                    @if ($person->isAccessDenied)
                        Доступ ограничен
                    @else
                        {{ $person->name ?? 'Не указан' }}
                        @if ($person->isCompany)
                            <x-sat::badge variant="soft" color="neutral">ЮЛ</x-sat::badge>
                        @endif
                    @endif
                </p>
                <p class="text-ui-xs text-ui-muted">
                    {{ mb_strtolower($person->position ?? 'должность не указана') }}
                    @if ($period = \Anzims\Globas\Support\Format::period($person->beginDate, $person->endDate))
                        {{ $period }}
                    @endif
                    @if ($person->taxNumber)
                        · ИНН {{ $person->taxNumber }}
                    @endif
                </p>
            </div>
        @empty
            <p class="text-ui-sm text-ui-muted">Данных о руководстве нет</p>
        @endforelse

        @if ($archive !== [])
            <details>
                <summary class="cursor-pointer text-ui-sm text-ui-muted">Архив изменений руководителей</summary>

                <div class="mt-2 grid gap-3">
                    @foreach ($archive as $person)
                        <div class="grid gap-0.5">
                            <p class="text-ui-sm">{{ $person->name ?? 'Не указан' }}</p>
                            <p class="text-ui-xs text-ui-muted">
                                {{ mb_strtolower($person->position ?? 'должность не указана') }}
                                @if ($period = \Anzims\Globas\Support\Format::period($person->beginDate, $person->endDate))
                                    {{ $period }}
                                @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</x-sat::card>
