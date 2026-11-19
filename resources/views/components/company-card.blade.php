@props([
    'identity' => null,
    'basic' => null,
    'variant' => 'cards',
    'plain' => false,
])

@includeIf('globas::components.company-card.'.$variant, [
    'identity' => $identity,
    'basic' => $basic,
    'plain' => $plain,
])
