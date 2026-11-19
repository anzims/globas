@php
    $legalForms = app(\Anzims\Globas\Support\LegalForms::class);
    $linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class);
    $denied = __('globas::globas.management.access_denied');
@endphp

<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($section->all() as $founder)
            @if ($founder->isAccessDenied)
                <p class="text-ui-sm text-gray-400">{{ $denied }}</p>
            @else
                @php
                    $isPerson = $founder->isPerson();
                    $isCompany = $founder->isCompany();
                    $nonResident = $founder->isNonResident();

                    $name = match (true) {
                        $isPerson => \Anzims\Globas\Support\NameCase::convert($founder->name),
                        $isCompany => $founder->name !== null
                            ? $legalForms->normalize($founder->name)->shortName
                            : null,
                        default => $founder->label(),
                    };

                    $parts = [];

                    if ($founder->share !== null) {
                        $parts[] = 'доля '.$founder->share.'%';
                    }

                    if (($period = $founder->period()) !== null) {
                        $parts[] = $period;
                    }

                    if ($isPerson && $founder->taxNumber !== null) {
                        $parts[] = 'ИНН '.$founder->taxNumber;
                    }

                    if ($isPerson && $founder->dateOfBirth !== null) {
                        $parts[] = 'др '.\Anzims\Globas\Support\Format::date($founder->dateOfBirth);
                    }

                    if ($nonResident) {
                        $country = $founder->countryCode;

                        $parts[] = $country !== null && $country !== 'RU'
                            ? 'нерезидент ('.$country.')'
                            : 'нерезидент';
                    }

                    $companyUrl = $isCompany && $founder->taxNumber !== null
                        ? $linkResolver->company($founder->taxNumber)
                        : null;
                @endphp

                <div class="grid gap-0.5">
                    <p class="text-ui-sm font-medium{{ $nonResident ? ' text-red-700' : '' }}">
                        {{ $name ?? 'Не указан' }}
                        @if ($isCompany)
                            <x-sat::badge variant="soft" color="neutral">ЮЛ</x-sat::badge>
                        @elseif ($founder->isOther())
                            <x-sat::badge variant="soft" color="neutral">прочие</x-sat::badge>
                        @endif
                    </p>
                    @if ($parts !== [] || ($isCompany && $founder->taxNumber !== null))
                        <p class="text-ui-xs text-ui-muted">
                            {{ implode(' · ', $parts) }}
                            @if ($isCompany && $founder->taxNumber !== null)
                                @if ($parts !== []) · @endif
                                @if ($companyUrl !== null)
                                    <a href="{{ $companyUrl }}" target="_blank" class="link">{{ $founder->taxNumber }}</a>
                                @else
                                    {{ $founder->taxNumber }}
                                @endif
                            @endif
                        </p>
                    @endif
                </div>
            @endif
        @empty
            <p class="text-ui-sm text-ui-muted">Учредители не указаны</p>
        @endforelse
    </div>
</x-sat::card>
