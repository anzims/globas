<?php

declare(strict_types=1);

use Anzims\Globas\Data\Management;

it('несколько должностей одного человека: все записи, точные дубли отброшены', function () {
    $management = Management::fromArray(['managementList' => [
        ['nameRu' => 'ИВАНОВ ИВАН', 'taxNumber' => '000000000000', 'managementPosition' => 'Директор', 'beginDate' => '2015-01-01T00:00:00'],
        ['nameRu' => 'ИВАНОВ ИВАН', 'taxNumber' => '000000000000', 'managementPosition' => 'Генеральный директор', 'beginDate' => '2020-01-01T00:00:00'],
        ['nameRu' => 'ИВАНОВ ИВАН', 'taxNumber' => '000000000000', 'managementPosition' => 'Генеральный директор', 'beginDate' => '2020-01-01T00:00:00'],
    ]]);

    $current = $management->current();

    expect($current)->toHaveCount(2)
        ->and(array_map(fn ($person) => $person->position, $current))->toBe(['Генеральный директор', 'Директор']);
});

it('эвристика плашки смотрит только на действующие записи', function () {
    // Архивная запись без должности — не повод показывать плашку.
    $management = Management::fromArray(['managementList' => [
        ['nameRu' => 'ПЕТРОВ ПЁТР', 'isMain' => false, 'beginDate' => '2010-01-01T00:00:00', 'endDate' => '2015-01-01T00:00:00'],
        ['nameRu' => 'ИВАНОВ ИВАН', 'managementPosition' => 'Директор', 'beginDate' => '2020-01-01T00:00:00'],
    ]]);

    expect($management->showsNoDistributionNotice())->toBeFalse();

    // Действующая запись без должности — повод.
    $management = Management::fromArray(['managementList' => [
        ['nameRu' => 'ИВАНОВ ИВАН', 'beginDate' => '2020-01-01T00:00:00'],
    ]]);

    expect($management->showsNoDistributionNotice())->toBeTrue();
});

it('пустая секция считается случаем плашки', function () {
    expect((new Management)->showsNoDistributionNotice())->toBeTrue()
        ->and((new Management)->isEmpty())->toBeTrue();
});
