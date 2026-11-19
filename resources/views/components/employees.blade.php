@props(['section', 'title' => 'Среднесписочная численность', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.employees.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
