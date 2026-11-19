@props(['section'])

@php($linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class))

<div class="text-ui-sm text-gray-700">{{ $section->line() }}</div>

@if ($section->groupsLine() !== null)
    <div class="mt-0.5 text-ui-sm text-ui-muted">{{ $section->groupsLine() }}</div>
@endif

@foreach ($section->groups as $group)
    <details class="mt-1">
        <summary class="cursor-pointer text-ui-sm text-gray-700">{{ $group->label }} — {{ $group->count() }}</summary>

        <ul class="mt-1 grid gap-1">
            @foreach ($group->shown() as $company)
                @php($url = $company->taxNumber !== null ? $linkResolver->company($company->taxNumber) : null)
                <li class="text-ui-sm {{ $company->style() }}">
                    <span class="font-medium">{{ $company->name ?? 'Название не указано' }}</span>

                    @if ($company->taxNumber !== null)
                        <span class="text-ui-muted">· ИНН</span>
                        @if ($url !== null)
                            <a href="{{ $url }}" target="_blank" class="link">{{ $company->taxNumber }}</a>
                        @else
                            {{ $company->taxNumber }}
                        @endif
                    @endif

                    @if ($company->registrationNumber !== null)
                        <span class="text-ui-muted">· ОГРН {{ $company->registrationNumber }}</span>
                    @endif

                    @if ($company->status !== null)
                        <span class="text-ui-muted">· {{ $company->status }}</span>
                    @endif

                    @if ($company->liquidationDate !== null)
                        <span class="text-ui-muted">· ликвидирована {{ $company->liquidationDate->format('d.m.Y') }}</span>
                    @endif

                    @if ($company->reasonsText() !== null)
                        <div class="text-ui-muted">Основание: {{ $company->reasonsText() }}</div>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($group->hiddenCount() > 0)
            <p class="mt-1 text-ui-sm text-ui-muted">
                Показаны первые {{ count($group->shown()) }} из {{ $group->count() }}.
            </p>
        @endif
    </details>
@endforeach
