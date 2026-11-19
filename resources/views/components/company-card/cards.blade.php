<x-sat::card {{ $attributes }}>
    <div class="grid gap-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <h3 class="text-base font-medium">{{ $basic?->shortName ?? $identity->name ?? 'Без названия' }}</h3>

            @if ($basic?->status)
                <x-sat::badge :color="$basic->status === 'Действующее' ? 'green' : 'red'">
                    {{ $basic->status }}
                </x-sat::badge>
            @endif
        </div>

        @if ($basic?->name && $basic->name !== $basic->shortName)
            <p class="text-ui-sm text-ui-muted">{{ $basic->name }}</p>
        @endif

        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
            @php
                $requisites = [
                    'ИНН' => $basic?->taxNumber ?? $identity->taxNumber,
                    'ОГРН' => $basic?->registrationNumber ?? $identity->registrationNumber,
                    'КПП' => $basic?->taxRegistrationReasonCode ?? $identity->taxRegistrationReasonCode,
                    'ОКПО' => $basic?->statisticalNumber ?? $identity->statisticalNumber,
                    'ОПФ' => $basic?->legalForm ?? $identity->legalForm,
                    'gID' => $identity?->companyId,
                ];

                // У ИП КПП нет: в поиске taxRegistrationReasonCode отсутствует.
                if (\Anzims\Globas\Support\LegalForm::isEntrepreneur($basic?->legalForm ?? $identity->legalForm)) {
                    unset($requisites['КПП']);
                }

                // Копируются только идентификаторы, ОПФ остаётся текстом.
                $copyable = ['ИНН', 'ОГРН', 'КПП', 'ОКПО', 'gID'];
            @endphp

            @foreach (array_filter($requisites) as $label => $value)
                <dt class="text-ui-muted">{{ $label }}</dt>
                <dd>
                    @if (in_array($label, $copyable, true))
                        <x-globas::copyable :value="$value" :label="$label" />
                    @else
                        {{ $value }}
                    @endif
                </dd>
            @endforeach
        </dl>

        @if ($basic?->foundationDate)
            <p class="text-ui-xs text-ui-muted">
                Зарегистрирована {{ \Anzims\Globas\Support\Format::date($basic->foundationDate) }}
            </p>
        @endif
    </div>
</x-sat::card>
