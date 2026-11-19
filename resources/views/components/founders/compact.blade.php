@php
    $legalForms = app(\Anzims\Globas\Support\LegalForms::class);
    $linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class);
    $denied = __('globas::globas.management.access_denied');
@endphp

<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Учредители</th>
            <td class="py-0.5 align-top text-gray-700">
                @forelse ($section->all() as $founder)
                    @php
                        $isPerson = $founder->isPerson();
                        $isCompany = $founder->isCompany();

                        $name = match (true) {
                            $isPerson => \Anzims\Globas\Support\NameCase::convert($founder->name),
                            $isCompany => $founder->name !== null
                                ? $legalForms->normalize($founder->name)->shortName
                                : null,
                            default => $founder->label(),
                        };

                        $share = $founder->share !== null ? $founder->share.'% ' : '';
                        $period = $founder->period();
                        $nonResident = $founder->isNonResident();

                        // у ФЛ ИНН — текстом, у ЮЛ — ссылкой на контрагента.
                        $personExtras = $isPerson
                            ? implode(' ', array_filter([
                                $founder->taxNumber !== null ? '(ИНН '.$founder->taxNumber.')' : null,
                                $founder->dateOfBirth !== null ? '(др '.\Anzims\Globas\Support\Format::date($founder->dateOfBirth).')' : null,
                            ]))
                            : '';

                        $companyHtml = '';
                        if ($isCompany && $founder->taxNumber !== null) {
                            $companyUrl = $linkResolver->company($founder->taxNumber);
                            $companyHtml = $companyUrl !== null
                                ? ' <a href="'.e($companyUrl).'" target="_blank" class="link">'.e($founder->taxNumber).'</a>'
                                : ' '.e($founder->taxNumber);
                        }

                        $periodHtml = $period !== null
                            ? ' <span class="text-sm text-gray-400">'.e($period).'</span>'
                            : '';
                        $nonResidentHtml = $nonResident
                            ? ' <span class="font-normal text-red-700">(нерезидент)</span>'
                            : '';
                    @endphp

                    @if ($founder->isAccessDenied)
                        <div class="py-0.5">{{ $denied }}</div>
                    @else
                        <div class="py-0.5{{ $nonResident ? ' text-red-700' : '' }}">{{ $share }}{{ $name ?? 'Не указан' }}{{ $personExtras !== '' ? ' '.$personExtras : '' }}{!! $companyHtml !!}{!! $periodHtml !!}{!! $nonResidentHtml !!}</div>
                    @endif
                @empty
                    нет данных
                @endforelse
            </td>
        </tr>
    </tbody>
</table>
