@props(['section', 'title' => 'Аффилированные компании', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.affiliated.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
