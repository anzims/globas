@php
    $name = $basic?->shortName ?? $identity?->name ?? '—';

    $taxNumber = $basic?->taxNumber ?? $identity?->taxNumber;
    $registrationNumber = $basic?->registrationNumber ?? $identity?->registrationNumber;
    $taxRegistrationReasonCode = $basic?->taxRegistrationReasonCode ?? $identity?->taxRegistrationReasonCode;
    $statisticalNumber = $basic?->statisticalNumber ?? $identity?->statisticalNumber;
    $companyId = $identity?->companyId;
    $isEntrepreneur = \Anzims\Globas\Support\LegalForm::isEntrepreneur($basic?->legalForm ?? $identity?->legalForm);
@endphp
{{-- Заголовок компактного вида: без кнопок и ссылок — для экспорта.
     Реквизиты копируются по клику (span, вёрстка не меняется). --}}
<div class="pb-2">
    <div class="text-lg font-medium text-gray-800">{{ $name }}</div>
    <div class="mt-0.5 text-xs text-gray-500">
        ИНН
        @if ($taxNumber)
            <x-globas::copyable :value="$taxNumber" label="ИНН" />
        @else
            —
        @endif
        · ОГРН
        @if ($registrationNumber)
            <x-globas::copyable :value="$registrationNumber" label="ОГРН" />
        @else
            —
        @endif
        @if (! $isEntrepreneur)
            · КПП
            @if ($taxRegistrationReasonCode)
                <x-globas::copyable :value="$taxRegistrationReasonCode" label="КПП" />
            @else
                —
            @endif
        @endif
        · ОКПО
        @if ($statisticalNumber)
            <x-globas::copyable :value="$statisticalNumber" label="ОКПО" />
        @else
            —
        @endif
        · gID
        @if ($companyId !== null && $companyId !== '')
            <x-globas::copyable :value="$companyId" label="gID" />
        @else
            —
        @endif
    </div>
</div>
