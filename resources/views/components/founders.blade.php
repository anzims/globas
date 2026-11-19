@props(['section', 'title' => 'Учредители', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.founders.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
