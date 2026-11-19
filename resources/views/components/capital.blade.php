@props(['section', 'title' => 'Уставный капитал', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.capital.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
