@props(['section', 'title' => 'Адреса', 'variant' => 'cards', 'plain' => false])

@includeIf('globas::components.addresses.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
])
