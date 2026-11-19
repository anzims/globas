<?php

declare(strict_types=1);

use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementArchive;
use Anzims\Globas\Data\ManagementPerson;

it('мапит реальную форму Credinform: вложенная должность и дата назначения', function () {
    $archive = ManagementArchive::fromArray(['naturalPersonList' => [
        [
            'lastNameRu' => 'ИВАНОВ',
            'firstNameRu' => 'ИВАН',
            'isMain' => true,
            'appointmentDate' => '2024-01-01T00:00:00',
            'managementPosition' => ['name' => 'ДИРЕКТОР', 'managementPositionGroup' => ['name' => 'РУКОВОДСТВО']],
        ],
        [
            'lastNameRu' => 'ПЕТРОВ',
            'firstNameRu' => 'ПЁТР',
            'isMain' => true,
            'appointmentDate' => '2019-01-01T00:00:00',
            'endDate' => '2020-01-01T00:00:00',
            'managementPosition' => ['managementPositionGroup' => ['name' => 'РУКОВОДИТЕЛЬ']],
        ],
    ]]);

    // Архив — по дате окончания, а не по isMain: строка без endDate отброшена.
    expect($archive->items)->toHaveCount(1)
        ->and($archive->items[0]->name)->toBe('ПЕТРОВ ПЁТР')
        ->and($archive->items[0]->position)->toBe('РУКОВОДИТЕЛЬ')
        ->and($archive->items[0]->date?->format('Y-m-d'))->toBe('2020-01-01');
});

it('ЕГРЮЛ: должность строкой, isMain определяет действующего', function () {
    $management = Management::fromArray(['managementList' => [
        ['nameRu' => 'Иванов Иван', 'managementPosition' => 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР', 'beginDate' => '2020-01-01T00:00:00'],
        ['nameRu' => 'Петров Пётр', 'managementPosition' => 'ДИРЕКТОР', 'isMain' => false, 'beginDate' => '2010-01-01T00:00:00'],
    ]]);

    expect($management->current())->toHaveCount(1)
        ->and($management->current()[0]->name)->toBe('Иванов Иван')
        ->and($management->archive())->toHaveCount(1);

    expect(ManagementPerson::fromArray([
        'nameRu' => 'Сидоров Сидор',
        'managementPosition' => ['name' => 'ДИРЕКТОР'],
        'isMain' => true,
    ])->isCurrent())->toBeTrue();
});

it('Credinform: действующие без даты окончания отделены от истории', function () {
    $archive = ManagementArchive::fromArray([
        'naturalPersonList' => [
            [
                'lastNameRu' => 'ИВАНОВ',
                'firstNameRu' => 'ИВАН',
                'isMain' => true,
                'appointmentDate' => '2024-01-01T00:00:00',
                'managementPosition' => ['name' => 'ДИРЕКТОР'],
                'taxNumber' => '000000000000',
            ],
            [
                'lastNameRu' => 'ПЕТРОВ',
                'firstNameRu' => 'ПЁТР',
                'beginDate' => '2010-01-01T00:00:00',
                'endDate' => '2019-01-01T00:00:00',
                'managementPosition' => ['name' => 'РУКОВОДИТЕЛЬ'],
            ],
        ],
        'companyList' => [
            [
                'nameRu' => 'ООО «УПРАВЛЯЮЩАЯ»',
                'managementPosition' => ['name' => 'УПРАВЛЯЮЩАЯ КОМПАНИЯ'],
            ],
        ],
    ]);

    $current = $archive->currentPeople();

    expect($archive->items)->toHaveCount(1)
        ->and($current)->toHaveCount(2)
        ->and($current[0]->name)->toBe('ИВАНОВ ИВАН')
        ->and($current[0]->position)->toBe('ДИРЕКТОР')
        ->and($current[0]->isCurrent())->toBeTrue()
        ->and($current[0]->beginDate?->format('Y-m-d'))->toBe('2024-01-01')
        ->and($current[1]->isCompany)->toBeTrue()
        ->and($archive->isEmpty())->toBeFalse();
});

it('пустой архив Credinform пуст и по действующим', function () {
    $archive = ManagementArchive::fromArray(['naturalPersonList' => [], 'companyList' => []]);

    expect($archive->isEmpty())->toBeTrue()
        ->and($archive->currentPeople())->toBe([]);
});
