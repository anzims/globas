<x-sat::card :title="$title">
    <div class="grid gap-3">
        @if (! $section->isEmpty())
            @include('globas::components.lizing.stats', ['section' => $section])
        @endif

        @forelse ($section->items as $notification)
            <div class="grid gap-0.5">
                <p class="text-ui-sm">{{ $notification->type ?? 'Сообщение' }}</p>
                <p class="text-ui-xs text-ui-muted">
                    {{ \Anzims\Globas\Support\Format::date($notification->date) }}
                    @if ($notification->number)
                        · № {{ $notification->number }}
                    @endif
                </p>

                @if ($notification->identifier)
                    <button
                        type="button"
                        wire:click="showFullText('{{ $notification->identifier }}', '{{ $notification->sourceId }}')"
                        class="w-fit text-ui-xs text-ui-accent underline underline-offset-2"
                    >
                        Показать полный текст
                    </button>
                @endif
            </div>
        @empty
            <p class="text-ui-sm text-ui-muted">Сообщений нет</p>
        @endforelse

        @if ($fullText !== null && $fullText->text !== null)
            <div class="border-t border-ui-border pt-2 text-ui-xs">
                @if ($fullText->isHtml)
                    {!! $fullText->text !!}
                @else
                    <p>{{ $fullText->text }}</p>
                @endif
            </div>
        @endif
    </div>
</x-sat::card>
