<x-globas::compact-row label="Отрасль">
    {{ $section->main()?->industry ?? $section->main()?->name ?? 'нет данных' }}
</x-globas::compact-row>
