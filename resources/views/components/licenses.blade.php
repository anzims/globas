@props(['section', 'title' => 'Лицензии', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.licenses.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
