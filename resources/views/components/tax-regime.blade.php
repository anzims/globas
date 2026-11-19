@props(['section', 'title' => 'Налоговый режим', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.tax-regime.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
