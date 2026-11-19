<x-sat::card :title="$title">
    <div class="px-1 {{ $section->style() }}">{{ $section->line() }}</div>

    @if ($section->hasCases())
        <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
            <dt class="text-ui-muted">Действующих производств</dt>
            <dd>{{ $section->activeCount() }}</dd>

            <dt class="text-ui-muted">Сумма</dt>
            <dd>{{ $section->activeSumText() }} ₽</dd>

            @if ($section->taxSumText() !== null)
                <dt class="text-ui-muted">Из них по налогам и сборам</dt>
                <dd>{{ $section->taxSumText() }} ₽</dd>
            @endif

            @if ($section->arrestCount() > 0)
                <dt class="text-ui-muted">С наложением ареста</dt>
                <dd>
                    {{ $section->arrestCount() }}@if ($section->arrestSumText() !== null) на {{ $section->arrestSumText() }} ₽@endif
                </dd>
            @endif
        </dl>
    @endif
</x-sat::card>
