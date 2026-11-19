@php
    $linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class);
@endphp

<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">СРО</th>
            <td class="py-0.5 align-top text-gray-700">
                @forelse ($section->all() as $membership)
                    @php
                        $url = $membership->taxNumber !== null ? $linkResolver->company($membership->taxNumber) : null;
                    @endphp
                    <div class="py-0.5 {{ $membership->style() }}">
                        {{ $membership->title() }}
                        @if ($membership->taxNumber !== null)
                            (ИНН
                            @if ($url !== null)
                                <a href="{{ $url }}" target="_blank" class="link">{{ $membership->taxNumber }}</a>
                            @else
                                {{ $membership->taxNumber }}
                            @endif
                            )
                        @endif
                        @if ($membership->status !== null)
                            <span>{{ $membership->status }}</span>
                        @endif
                    </div>
                @empty
                    {{ $section->line() }}
                @endforelse
            </td>
        </tr>
    </tbody>
</table>
