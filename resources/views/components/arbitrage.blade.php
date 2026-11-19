@props(['section', 'title' => 'Арбитраж', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.arbitrage.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
