<table class="w-full border-collapse text-sm">
    <colgroup>
        <col style="width: 16.6667%">
        <col style="width: 83.3333%">
    </colgroup>
    <tbody>
        <tr>
            <th scope="row" class="py-0.5 pr-3 text-left align-top font-normal text-gray-400">Банкротство</th>
            <td class="py-0.5 align-top text-gray-700">
                <div class="py-0.5">{{ $section->line() }}</div>

                <details class="mt-1">
                    <summary class="cursor-pointer text-ui-sm text-ui-muted">Коммерсантъ (второй канал)</summary>

                    @if ($kommersantState === 'idle')
                        <button type="button" wire:click="loadKommersant" class="mt-1 text-ui-sm text-ui-accent underline underline-offset-2">
                            Показать сообщения «Коммерсантъ»
                        </button>
                    @elseif ($kommersantState === 'error')
                        <p class="mt-1 text-ui-sm text-ui-muted">{{ $kommersantError ?? 'Не удалось загрузить' }}</p>
                    @elseif ($kommersant !== null)
                        @include('globas::components.bankruptcy.rows', ['section' => $kommersant])
                    @endif
                </details>
            </td>
        </tr>
    </tbody>
</table>
