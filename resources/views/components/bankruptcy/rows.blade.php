@props(['section'])

@if ($section->shown() !== [])
    <ul class="mt-2 grid gap-1">
        @foreach ($section->shown() as $item)
            <li class="border-t border-black/5 pt-1 first:border-0 first:pt-0">
                <details>
                    <summary class="cursor-pointer">
                        <span class="text-ui-sm text-ui-muted">{{ $item->dateText() }}</span>
                        <span class="text-ui-sm text-gray-700">{{ $item->typeLabel() }}</span>
                        @if ($item->number !== null)
                            <span class="text-ui-sm text-ui-muted">№ {{ $item->number }}</span>
                        @endif
                        @if ($item->sourceLabel() !== null)
                            <span class="text-ui-muted">· {{ $item->sourceLabel() }}</span>
                        @endif
                        @if ($item->isAnnulled())
                            <span class="text-ui-muted">· аннулировано</span>
                        @endif
                        @if ($item->summary() !== null)
                            <div class="text-ui-sm text-gray-600">{{ $item->summary() }}</div>
                        @endif
                    </summary>

                    @if ($item->text !== null)
                        <div class="mt-1 whitespace-pre-line text-ui-sm text-gray-700">{{ $item->text }}</div>
                    @endif

                    @if ($item->additionalText !== null)
                        <div class="mt-1 text-ui-sm text-ui-muted">{{ $item->additionalText }}</div>
                    @endif

                    @if ($item->annuls !== null)
                        <div class="mt-1 text-ui-sm text-ui-muted">Аннулирует сообщение № {{ $item->annuls }}.</div>
                    @endif

                    @if ($item->sides !== [])
                        <div class="mt-1 text-ui-sm text-ui-muted">Стороны: {{ implode(', ', $item->sides) }}.</div>
                    @endif
                </details>
            </li>
        @endforeach
    </ul>

    @if ($section->hiddenCount() > 0)
        <p class="mt-1 text-ui-sm text-ui-muted">
            Показаны первые {{ count($section->shown()) }} из {{ $section->count() }}.
        </p>
    @endif
@else
    <p class="mt-2 text-ui-sm text-ui-muted">{{ $section->line() }}</p>
@endif
