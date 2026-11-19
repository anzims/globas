@props(['section', 'title' => 'Исполнительные производства', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.enforcement.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
