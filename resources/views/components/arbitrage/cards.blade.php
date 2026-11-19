<x-sat::card :title="$title">
    <div class="grid gap-1 text-sm">
        @include('globas::components.arbitrage.lines', ['section' => $section])
    </div>
</x-sat::card>
