<?php

declare(strict_types=1);

use Anzims\Globas\GlobasManager;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $data
 */
function fakeSections(string $path, array $data): void
{
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*'.$path.'*' => dataResponse($data),
    ]);
}

it('мапит BasicInformation', function () {
    fakeSections('BasicInformation', [
        'shortName' => 'ООО «Ромашка»',
        'name' => 'Общество с ограниченной ответственностью «Ромашка»',
        'status' => ['name' => 'Действующее'],
        'taxNumber' => '7100000000',
        'registrationNumber' => '1027400000000',
        'foundationDateFloat' => ['date' => '2005-03-01T00:00:00'],
    ]);

    $section = app(GlobasManager::class)->basicInformation('7100000000');

    expect($section?->shortName)->toBe('ООО «Ромашка»')
        ->and($section?->status)->toBe('Действующее')
        ->and($section?->foundationDate?->format('Y-m-d'))->toBe('2005-03-01');
});

it('мапит адреса', function () {
    fakeSections('AddressesByCredinform', [
        'addresses' => [[
            'postCode' => '454000',
            'region' => ['name' => 'Челябинская обл.'],
            'city' => 'Челябинск',
            'street' => 'ул. Кирова, 1',
            'addressType' => 'Юридический',
            'addressUpdateDate' => '2024-05-01T00:00:00',
        ]],
    ]);

    $section = app(GlobasManager::class)->addresses('7100000000');

    expect($section?->items)->toHaveCount(1)
        ->and($section?->items[0]->region)->toBe('Челябинская обл.')
        ->and($section?->items[0]->updateDate?->format('Y-m-d'))->toBe('2024-05-01');
});

it('мапит виды деятельности и находит основную', function () {
    fakeSections('CompanyInformation/Activities', [
        'kindOfActivityList' => [
            ['isMain' => false, 'industry' => ['name' => 'Торговля'], 'kindOfActivity' => ['name' => 'Оптовая торговля', 'code' => '46']],
            ['isMain' => true, 'industry' => ['name' => 'Обрабатывающие производства'], 'kindOfActivity' => ['name' => 'Производство', 'code' => '10']],
        ],
    ]);

    $section = app(GlobasManager::class)->activities('7100000000');

    expect($section?->main()?->industry)->toBe('Обрабатывающие производства')
        ->and($section?->main()?->code)->toBe('10');
});

it('мапит руководство: действующие и архив', function () {
    fakeSections('ManagementByUnifiedStateRegister', [
        'managementList' => [
            ['nameRu' => 'Иванов Иван Иванович', 'managementPosition' => 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР', 'beginDate' => '2019-01-10T00:00:00'],
            ['nameRu' => 'Петров Пётр', 'managementPosition' => 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР', 'beginDate' => '2010-01-01T00:00:00', 'endDate' => '2019-01-09T00:00:00'],
            ['managementPosition' => 'УПРАВЛЯЮЩАЯ КОМПАНИЯ', 'taxNumber' => '7400000000'],
        ],
    ]);

    $section = app(GlobasManager::class)->management('7100000000');

    expect($section?->current())->toHaveCount(2)
        ->and($section?->archive())->toHaveCount(1)
        ->and($section?->current()[1]->isCompany)->toBeTrue()
        ->and($section?->current()[0]->position)->toBe('ГЕНЕРАЛЬНЫЙ ДИРЕКТОР');
});

it('берёт самую свежую ССЧ по данным ФНС', function () {
    fakeSections('NumberOfEmployees', [
        'employeesNumberList' => [
            ['dataDate' => '2023-01-01T00:00:00', 'number' => 100, 'source' => 'По данным ФНС'],
            ['dataDate' => '2024-01-01T00:00:00', 'number' => 120, 'source' => 'по данным ФНС – среднесписочная'],
            ['dataDate' => '2025-01-01T00:00:00', 'number' => 130, 'source' => 'Расчёт'],
        ],
    ]);

    $latest = app(GlobasManager::class)->employees('7100000000')?->latest();

    expect($latest?->number)->toBe(120)
        ->and($latest?->dataDate?->format('Y'))->toBe('2024');
});

it('берёт уставный капитал по данным ФНС и переводит RUB в знак', function () {
    fakeSections('ShareCapitalHistory', [
        'historyShareCapitalList' => [
            ['date' => '2010-01-01T00:00:00', 'value' => '10000', 'currency' => ['currencyCode' => 'RUB'], 'sourceName' => 'ФНС'],
            ['date' => '2020-01-01T00:00:00', 'value' => '50000', 'currency' => ['currencyCode' => 'RUB'], 'sourceName' => 'ФНС'],
            ['date' => '2022-01-01T00:00:00', 'value' => '1', 'currency' => ['currencyCode' => 'RUB'], 'sourceName' => 'Глобас'],
        ],
    ]);

    $latest = app(GlobasManager::class)->capitalHistory('7100000000')?->latest();

    expect($latest?->value)->toBe('50000')
        ->and($latest?->currencyCode)->toBe('₽');
});

it('возвращает null, если компания не найдена', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => []]),
    ]);

    expect(app(GlobasManager::class)->management('7100000000'))->toBeNull();
});
