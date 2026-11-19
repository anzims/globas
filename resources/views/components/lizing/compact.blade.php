<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Лизинг</th>
            <td class="py-0.5 align-top text-gray-700">
                @if ($section->isEmpty())
                    нет данных
                @else
                    @include('globas::components.lizing.stats', ['section' => $section])
                @endif
            </td>
        </tr>
    </tbody>
</table>
