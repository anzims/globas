@props([
    'section',
    'title' => 'Банкротство',
    'variant' => 'cards',
    'plain' => false,
    'kommersant' => null,
    'kommersantState' => 'idle',
    'kommersantError' => null,
])

@includeIf('globas::components.bankruptcy.'.$variant, [
    'section' => $section,
    'title' => $title,
    'plain' => $plain,
    'kommersant' => $kommersant,
    'kommersantState' => $kommersantState,
    'kommersantError' => $kommersantError,
])
