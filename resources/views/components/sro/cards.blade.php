@php
    $linkResolver = app(\Anzims\Globas\Contracts\LinkResolver::class);
@endphp

<x-sat::card :title="$title">
    <div class="grid gap-2">
        @forelse ($section->all() as $membership)
            @php
                $url = $membership->taxNumber !== null ? $linkResolver->company($membership->taxNumber) : null;
            @endphp
            <div class="text-ui-sm {{ $membership->style() }}">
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
            <p class="text-ui-sm text-ui-muted">{{ $section->line() }}</p>
        @endforelse
    </div>
</x-sat::card>
