<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Лицензии</th>
            <td class="py-0.5 align-top text-gray-700">
                <div class="py-0.5">{{ $section->line() }}</div>

                @foreach ($section->shown() as $license)
                    <div class="py-0.5">
                        <span class="font-medium">{{ $license->title() }}</span>
                        @if ($license->status !== null)
                            <span class="text-ui-muted">{{ $license->status }}</span>
                        @endif
                        @if ($license->industry !== null)
                            <span class="text-ui-muted">· {{ $license->industry }}</span>
                        @endif
                        @if ($license->period() !== null)
                            <div class="text-ui-sm text-ui-muted">{{ $license->period() }}</div>
                        @endif
                        @foreach ($license->areas as $area)
                            <div class="text-ui-sm text-gray-600">{{ $area }}</div>
                        @endforeach
                    </div>
                @endforeach

                @if ($section->hiddenCount() > 0)
                    <div class="py-0.5 text-ui-sm text-ui-muted">Ещё {{ $section->hiddenCount() }}.</div>
                @endif
            </td>
        </tr>
    </tbody>
</table>
