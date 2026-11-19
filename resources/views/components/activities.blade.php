@props(['section', 'title' => 'Деятельность', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.activities.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
