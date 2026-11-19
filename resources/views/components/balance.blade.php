@props(['section', 'title' => 'Бухгалтерская отчётность', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.balance.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
