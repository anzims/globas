@props(['section', 'title' => 'Учредители'])

<x-sat::card :title="$title">
    <div class="grid gap-3">
        @forelse ($section->current() as $founder)
            <div class="grid gap-0.5">
                <p class="text-ui-sm font-medium">
                    {{ $founder->name ?? 'Не указан' }}
                    @if ($founder->type === 'company')
                        <x-sat::badge variant="soft" color="neutral">ЮЛ</x-sat::badge>
                    @endif
                </p>
                <p class="text-ui-xs text-ui-muted">
                    @if ($founder->share)
                        доля {{ $founder->share }}%
                    @endif
                    @if ($founder->shareSince)
                        с {{ \Anzims\Globas\Support\Format::date($founder->shareSince) }}
                    @endif
                    @if ($founder->countryCode && $founder->countryCode !== 'RU')
                        · {{ $founder->countryCode }}
                    @endif
                </p>
            </div>
        @empty
            <p class="text-ui-sm text-ui-muted">Учредители не указаны</p>
        @endforelse
    </div>
</x-sat::card>
