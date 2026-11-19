@props(['section', 'title' => 'Критерии ФНС', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.criteria-report.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
