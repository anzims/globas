<?php

declare(strict_types=1);

use Anzims\Globas\Support\NameCase;

it('приводит ФИО из капса к нормальному виду', function () {
    expect(NameCase::convert('ИВАНОВ ИВАН ИВАНОВИЧ'))->toBe('Иванов Иван Иванович');
});

it('обрабатывает двойные фамилии и дефисы', function () {
    expect(NameCase::convert('ПЕТРОВА-СИДОРОВА МАРИЯ ИВАНОВНА'))
        ->toBe('Петрова-Сидорова Мария Ивановна');
    expect(NameCase::convert('ИВАНОВ-ПЕТРОВ ПЁТР СЕРГЕЕВИЧ'))
        ->toBe('Иванов-Петров Пётр Сергеевич');
});

it('сохраняет аббревиатуры', function () {
    expect(NameCase::convert('ООО РОМАШКА'))->toBe('ООО Ромашка')
        ->and(NameCase::convert('АО ЭТП'))->toBe('АО ЭТП')
        ->and(NameCase::convert('ИП ПЕТРОВ ПЁТР ПЕТРОВИЧ'))->toBe('ИП Петров Пётр Петрович');
});

it('не трогает уже нормализованные строки', function () {
    expect(NameCase::convert('Иванов Иван Иванович'))->toBe('Иванов Иван Иванович')
        ->and(NameCase::convert('ООО «Ромашка»'))->toBe('ООО «Ромашка»')
        ->and(NameCase::convert(null))->toBeNull();
});
