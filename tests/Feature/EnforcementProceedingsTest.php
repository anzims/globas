<?php

declare(strict_types=1);

use Anzims\Globas\Data\EnforcementProceeding;
use Anzims\Globas\Data\EnforcementProceedings;
use Anzims\Globas\Livewire\EnforcementBlock;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Фикстура tests/Fixtures/enforcement.json — синтетические данные; форма и
 * названия полей сверены с живым ответом. Поддерживаются оба вида: прямой
 * ответ CompanyInformation/EnforcementProceedings (`data`) и секция внутри
 * CompanySection/GetCompaniesSections. Реальных ИНН и компаний в
 * отслеживаемых файлах нет.
 */

/**
 * @return array<string, mixed>
 */
function enforcementFixture(): array
{
    $path = __DIR__.'/../Fixtures/enforcement.json';
    $data = json_decode((string) file_get_contents($path), true);

    if (! is_array($data)) {
        throw new RuntimeException('Не читается фикстура исполнительных производств: '.$path);
    }

    return $data;
}

/**
 * Ответ прямого эндпоинта: секция лежит в `data`.
 *
 * @return array<string, mixed>
 */
function enforcementDirectFixture(): array
{
    $nested = enforcementFixture();
    $section = $nested['companiesData']['00000000-0000-0000-0000-000000000001']['enforcementProceedings'];

    return ['data' => $section, 'commentRu' => 'Успешно'];
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function enforcementPayload(array $rows): array
{
    return [
        'companiesData' => [
            '00000000-0000-0000-0000-000000000001' => [
                'enforcementProceedings' => [
                    'totalCount' => count($rows),
                    'enforcementProceedingList' => $rows,
                ],
            ],
        ],
        'commentRu' => 'Успешно',
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function enforcementRow(array $overrides = []): array
{
    return array_merge([
        'number' => '1/2026',
        'status' => 'Активно',
        'resultKey' => 'Active',
        'subjectOfEnforcement' => 'Штраф гибдд',
        'subjectOfEnforcementGroupKey' => 'Penalties',
        'amountOfDebt' => 1000,
        'amountOfOutstandingDebt' => 1000,
    ], $overrides);
}

it('мапит производства из ответа GetCompaniesSections', function () {
    $section = EnforcementProceedings::fromArray(enforcementFixture());

    expect($section->hasData)->toBeTrue()
        ->and($section->items)->toHaveCount(4)
        ->and($section->totalCount)->toBe(4)
        ->and($section->items[1]->number)->toBe('2/2026')
        ->and($section->items[1]->subject)->toBe(EnforcementProceeding::SUBJECT_TAX)
        ->and($section->items[1]->outstandingDebt)->toBe(2500.0)
        ->and($section->items[3]->isActive())->toBeFalse();
});

it('считает активные дела, суммы по налогам и арестам', function () {
    $section = EnforcementProceedings::fromArray(enforcementFixture());

    expect($section->activeCount())->toBe(3)
        ->and($section->activeSum())->toBe(4750.0)
        ->and($section->activeSumText())->toBe('4 750')
        ->and($section->taxSum())->toBe(2500.0)
        ->and($section->taxSumText())->toBe('2 500')
        ->and($section->arrestCount())->toBe(1)
        ->and($section->arrestSumText())->toBe('750');
});

it('строит строку и красную плашку при наличии активных дел', function () {
    $section = EnforcementProceedings::fromArray(enforcementFixture());

    expect($section->line())->toBe(
        'Текущих исполнительных производств: 3 на сумму 4 750 р. '
        .'Из них по налогам и сборам 2 500 р. '
        .'Дел, связанных с наложением ареста 1 на сумму 750 р.',
    )->and($section->style())->toBe('bg-red-600 text-white');
});

it('зелёная плашка, если активных дел нет', function () {
    $section = EnforcementProceedings::fromArray(enforcementPayload([
        enforcementRow(['status' => 'Завершено 10.10.2024', 'resultKey' => 'Terminated']),
        enforcementRow(['status' => "Невозможно взыскать с 10.02.2017\nМестонахождение должника неизвестно", 'resultKey' => 'CannotBeEnforced', 'amountOfOutstandingDebt' => null]),
    ]));

    expect($section->hasData)->toBeTrue()
        ->and($section->activeCount())->toBe(0)
        ->and($section->line())->toBe('Исполнительные производства отсутствуют')
        ->and($section->style())->toBe('bg-green-100 text-green-900');
});

it('серый текст, если данных о секции нет', function () {
    $section = EnforcementProceedings::fromArray([]);

    expect($section->hasData)->toBeFalse()
        ->and($section->line())->toBe('Данные об исполнительных производствах отсутствуют')
        ->and($section->style())->toBe('text-green-900');
});

it('не завышает суммы из-за завершённых дел без непогашенной задолженности', function () {
    $section = EnforcementProceedings::fromArray(enforcementPayload([
        enforcementRow(['amountOfOutstandingDebt' => 1200.5]),
        enforcementRow(['status' => 'Завершено 01.01.2025', 'resultKey' => 'Terminated']),
    ]));

    expect($section->activeCount())->toBe(1)
        ->and($section->activeSum())->toBe(1200.5);
});

it('компактный вид выводит сводку с классом плашки', function () {
    $section = EnforcementProceedings::fromArray(enforcementFixture());

    $html = Blade::render('<x-globas::enforcement :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('Исполнительные производства')
        ->and($html)->toContain('Текущих исполнительных производств: 3')
        ->and($html)->toContain('bg-red-600 text-white');
});

it('карточный вид выводит агрегаты', function () {
    $section = EnforcementProceedings::fromArray(enforcementFixture());

    $html = Blade::render('<x-globas::enforcement :section="$section" variant="cards" />', ['section' => $section]);

    expect($html)->toContain('Действующих производств')
        ->and($html)->toContain('4 750')
        ->and($html)->toContain('2 500')
        ->and($html)->toContain('750');
});

it('блок догружает секцию прямым эндпоинтом', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/EnforcementProceedings*' => Http::response(enforcementDirectFixture()),
    ]);

    Livewire::test(EnforcementBlock::class, ['inn' => '7100000000'])
        ->assertSee('wire:init="load"', false)
        ->assertDontSee('Текущих исполнительных производств')
        ->call('load')
        ->assertSee('Текущих исполнительных производств');

    expect(sentTimes('CompanyInformation/EnforcementProceedings'))->toBe(1)
        ->and(sentTimes('GetCompaniesSections'))->toBe(0);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => ($data['results'] ?? null) === ['Active']);

    expect($body['companyId'])->toBe('company-guid')
        ->and($body['limit'])->toBe(500)
        ->and($body)->not->toHaveKey('sectionKeyList');
});

it('блок без данных показывает сообщение об отсутствии данных', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/EnforcementProceedings*' => Http::response([
            'data' => null,
            'commentRu' => 'Успешно',
        ]),
    ]);

    Livewire::test(EnforcementBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('Данные об исполнительных производствах отсутствуют')
        ->assertSee('text-green-900', false);
});
