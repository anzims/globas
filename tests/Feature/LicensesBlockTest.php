<?php

declare(strict_types=1);

use Anzims\Globas\Data\Licenses;
use Anzims\Globas\Livewire\LicensesBlock;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Синтетические лицензии: реальных ИНН, названий и номеров лицензий в
 * отслеживаемых файлах нет. Форма полей сверена с живым ответом Licenses.
 */

/**
 * @param  list<array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function licensesPayload(array $rows, ?int $total = null): array
{
    return [
        'licenseList' => $rows,
        'totalCount' => $total ?? count($rows),
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function licenseRow(array $overrides = []): array
{
    return array_merge([
        'number' => 'Л-0001',
        'numberERUL' => '',
        'numberDop' => '',
        'beginDate' => '2026-02-27T00:00:00',
        'status' => 'Действующая',
        'statusKey' => 'Active',
        'licenseIndustry' => ['name' => 'Фармацевтическая деятельность'],
        'licenseAreaList' => [
            ['licenseAreaData' => 'Город Москва', 'licenseAreaWork' => 'Розничная торговля'],
        ],
    ], $overrides);
}

it('мапит лицензию: бессрочная без endDate и без списка территорий', function () {
    $licenses = Licenses::fromArray(licensesPayload([
        licenseRow(),
        licenseRow([
            'number' => 'Л-0002',
            'beginDate' => '2016-01-01T00:00:00',
            'endDate' => '2023-09-01T00:00:00',
            'status' => 'Недействующая',
            'statusKey' => 'Inactive',
            'licenseAreaList' => null,
        ]),
    ]));

    expect($licenses->hasData)->toBeTrue()
        ->and($licenses->items)->toHaveCount(2)
        ->and($licenses->items[0]->isIndefinite())->toBeTrue()
        ->and($licenses->items[0]->period())->toBe('с 27.02.2026, бессрочно')
        ->and($licenses->items[0]->areas)->toBe(['Город Москва — Розничная торговля'])
        ->and($licenses->items[1]->isActive())->toBeFalse()
        ->and($licenses->items[1]->period())->toBe('с 01.01.2016 по 01.09.2023')
        ->and($licenses->items[1]->areas)->toBe([]);
});

it('считает действующие и бессрочные лицензии по totalCount', function () {
    $licenses = Licenses::fromArray(licensesPayload([
        licenseRow(),
        licenseRow(['number' => 'Л-0002', 'endDate' => '2030-01-01T00:00:00']),
    ], total: 7));

    expect($licenses->activeCount())->toBe(7)
        ->and($licenses->indefiniteCount())->toBe(1)
        ->and($licenses->line())->toBe(
            'Действующих лицензий: 7, из них бессрочных — 1. Фармацевтическая деятельность',
        );
});

it('различает «лицензий нет» и «данных нет»', function () {
    $empty = Licenses::fromArray(['totalCount' => 0]);
    $missing = Licenses::fromArray([]);

    expect($empty->hasData)->toBeTrue()
        ->and($empty->line())->toBe('Лицензии отсутствуют')
        ->and($missing->hasData)->toBeFalse()
        ->and($missing->line())->toBe('Данные о лицензиях отсутствуют');
});

it('компактный вид выводит сводку и записи', function () {
    $section = Licenses::fromArray(licensesPayload([licenseRow()]));

    $html = Blade::render('<x-globas::licenses :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('Лицензии')
        ->and($html)->toContain('Действующих лицензий: 1')
        ->and($html)->toContain('№ Л-0001')
        ->and($html)->toContain('с 27.02.2026, бессрочно');
});

it('карточный вид выводит отрасль и территории', function () {
    $section = Licenses::fromArray(licensesPayload([licenseRow()]));

    $html = Blade::render('<x-globas::licenses :section="$section" variant="cards" />', ['section' => $section]);

    expect($html)->toContain('Фармацевтическая деятельность')
        ->and($html)->toContain('Город Москва — Розничная торговля');
});

it('блок догружает лицензии прямым эндпоинтом с максимальным лимитом', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/Licenses*' => dataResponse(licensesPayload([licenseRow()])),
    ]);

    Livewire::test(LicensesBlock::class, ['inn' => '7100000000'])
        ->assertSee('wire:init="load"', false)
        ->call('load')
        ->assertSee('Действующих лицензий: 1');

    expect(sentTimes('CompanyInformation/Licenses'))->toBe(1)
        ->and(sentTimes('GetCompaniesSections'))->toBe(0);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => ($data['limit'] ?? null) === 500);

    expect($body['companyId'])->toBe('company-guid');
});

it('пустой ответ API — состояние «данных нет», а не ошибка', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/Licenses*' => Http::response(['commentRu' => 'Успешно']),
    ]);

    Livewire::test(LicensesBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSet('state', 'empty')
        ->assertSee('Данные о лицензиях отсутствуют');
});
