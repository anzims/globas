@props(['section', 'title' => 'Рекомендованные списки', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.recommended-lists.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
