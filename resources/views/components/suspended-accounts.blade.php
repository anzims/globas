@props([
    'section',
    'title' => 'Блокировка счетов',
    'variant' => 'cards',
    'plain' => false,
    'canRefresh' => false,
    'refreshQueued' => false,
])

@includeIf('globas::components.suspended-accounts.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
    'canRefresh' => $canRefresh,
    'refreshQueued' => $refreshQueued,
])
