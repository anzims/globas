@props(['section', 'archive' => null, 'title' => 'Руководство', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.management.'.$variant, [
    'section' => $section,
    'archive' => $archive,
    'title' => $title,
    'plain' => $plain,
])
