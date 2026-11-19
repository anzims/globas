@props(['section', 'title' => 'Лизинг', 'variant' => 'cards', 'plain' => false, 'fullText' => null])

@includeIf('globas::components.lizing.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
    'fullText' => $fullText,
])
