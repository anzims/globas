@props(['section', 'title' => 'СРО', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.sro.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
