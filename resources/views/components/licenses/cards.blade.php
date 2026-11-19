<x-sat::card :title="$title">
    <div class="text-ui-sm text-gray-700">{{ $section->line() }}</div>

    @if ($section->shown() !== [])
        <ul class="mt-2 grid gap-2">
            @foreach ($section->shown() as $license)
                <li class="border-t border-black/5 pt-2 first:border-0 first:pt-0">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <span class="font-medium text-gray-800">{{ $license->title() }}</span>
                        @if ($license->status !== null)
                            <span class="text-ui-sm text-ui-muted">{{ $license->status }}</span>
                        @endif
                    </div>

                    @if ($license->industry !== null)
                        <div class="text-ui-sm text-ui-muted">{{ $license->industry }}</div>
                    @endif

                    @if ($license->period() !== null)
                        <div class="text-ui-sm text-ui-muted">{{ $license->period() }}</div>
                    @endif

                    @foreach ($license->areas as $area)
                        <div class="text-ui-sm text-gray-600">{{ $area }}</div>
                    @endforeach

                    @if ($license->issuingAuthority !== null)
                        <div class="text-ui-sm text-ui-muted">{{ $license->issuingAuthority }}</div>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($section->hiddenCount() > 0)
            <p class="mt-1 text-ui-sm text-ui-muted">Ещё {{ $section->hiddenCount() }}.</p>
        @endif
    @endif
</x-sat::card>
