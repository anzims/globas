<x-globas::compact-row label="Название">
    {{ $basic?->shortName ?? $identity?->name ?? 'нет данных' }}
</x-globas::compact-row>
