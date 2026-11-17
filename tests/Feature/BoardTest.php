<?php

declare(strict_types=1);

use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementPerson;
use Illuminate\Support\Facades\Blade;

it('доска только раскладывает блоки', function () {
    $html = Blade::render('<x-globas::board><p>блок</p></x-globas::board>');

    expect($html)->toContain('блок')
        ->and($html)->toContain('grid');
});

it('презентационный компонент рендерится по DTO без Livewire', function () {
    $section = new Management([
        new ManagementPerson(name: 'Петров Пётр', position: 'ДИРЕКТОР'),
    ]);

    $html = Blade::render('<x-globas::management :section="$section" />', ['section' => $section]);

    expect($html)->toContain('Петров Пётр')
        ->and($html)->toContain('директор');
});
