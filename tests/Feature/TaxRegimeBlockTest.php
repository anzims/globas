<?php

declare(strict_types=1);

use Anzims\Globas\Data\TaxRegime;
use Anzims\Globas\Livewire\TaxRegimeBlock;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Синтетические открытые данные ФНС: реальных компаний и ИНН в файле нет.
 */

/**
 * @param  list<string>  $names
 * @return array<string, mixed>
 */
function taxRegimeRow(string $date, array $names): array
{
    return [
        'dataDate' => $date,
        'taxRegimeList' => array_map(static fn (string $name): array => ['name' => $name], $names),
    ];
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function taxPayload(array $rows, array $extra = []): array
{
    return array_merge(['specialTaxRegimeList' => $rows], $extra);
}

const TAX_USN = 'УСН (упрощенная система налогообложения)';

const TAX_PSN = 'ПСН (Патентная система налогообложения)';

it('берёт спецрежимы с максимальной dataDate и склеивает их через плюс', function () {
    $regime = TaxRegime::fromArray(taxPayload([
        taxRegimeRow('2017-01-01T00:00:00', [TAX_USN]),
        taxRegimeRow('2025-01-01T00:00:00', [TAX_USN]),
        taxRegimeRow('2025-04-01T00:00:00', [TAX_USN, TAX_PSN]),
    ]));

    expect($regime->hasData)->toBeTrue()
        ->and($regime->regimes)->toBe([TAX_USN, TAX_PSN])
        ->and($regime->dataDate?->format('Y-m-d'))->toBe('2025-04-01')
        ->and($regime->line())->toBe(TAX_USN.' + '.TAX_PSN.' (на 01.04.2025)');
});

it('отсутствие ключа спецрежима — это ОСНО', function () {
    $regime = TaxRegime::fromArray([
        'employeesCountList' => [
            ['dataDate' => '2024-12-31T00:00:00', 'value' => 100],
        ],
    ]);

    expect($regime->hasData)->toBeTrue()
        ->and($regime->hasSpecialRegime())->toBeFalse()
        ->and($regime->line())->toBe('ОСНО (по данным ФНС)');
});

it('сохраняет остальные ряды ФНС для будущего блока', function () {
    $regime = TaxRegime::fromArray(taxPayload([], [
        'employeesCountList' => [['dataDate' => '2024-12-31T00:00:00', 'value' => 100]],
        'totalIncomeAndExpenditureList' => [['dataDate' => '2024-12-31T00:00:00', 'incomeValue' => 500]],
        'totalTaxesFeesAndInsurancePaymentsList' => [['dataDate' => '2024-12-31T00:00:00', 'paidValue' => 10]],
    ]));

    expect($regime->employees)->toHaveCount(1)
        ->and($regime->incomeExpenditure)->toHaveCount(1)
        ->and($regime->taxes)->toHaveCount(1);
});

it('пустой ответ — состояние «данных нет»', function () {
    $regime = TaxRegime::fromArray([]);

    expect($regime->hasData)->toBeFalse()
        ->and($regime->line())->toBe('Данные ФНС отсутствуют');
});

it('оба вида выводят строку режима', function () {
    $section = TaxRegime::fromArray(taxPayload([
        taxRegimeRow('2025-04-01T00:00:00', [TAX_USN, TAX_PSN]),
    ]));

    $compact = Blade::render('<x-globas::tax-regime :section="$section" variant="compact" />', ['section' => $section]);
    $cards = Blade::render('<x-globas::tax-regime :section="$section" variant="cards" />', ['section' => $section]);

    expect($compact)->toContain('Налоговый режим')
        ->and($compact)->toContain('на 01.04.2025')
        ->and($cards)->toContain('на 01.04.2025');
});

it('блок догружает режим прямым эндпоинтом', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/FederalTaxServiceOpenData*' => dataResponse(taxPayload([
            taxRegimeRow('2025-04-01T00:00:00', [TAX_USN]),
        ])),
    ]);

    Livewire::test(TaxRegimeBlock::class, ['inn' => '7100000000'])
        ->assertSee('wire:init="load"', false)
        ->call('load')
        ->assertSee('УСН (упрощенная система налогообложения) (на 01.04.2025)');

    expect(sentTimes('FederalTaxServiceOpenData'))->toBe(1)
        ->and(sentTimes('GetCompaniesSections'))->toBe(0);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => ($data['companyId'] ?? null) === 'company-guid');

    expect($body)->not->toHaveKey('specialTaxRegimeList');
});

it('пустой ответ API показывает отсутствие данных ФНС', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/FederalTaxServiceOpenData*' => Http::response(['commentRu' => 'Успешно']),
    ]);

    Livewire::test(TaxRegimeBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSet('state', 'empty')
        ->assertSee('Данные ФНС отсутствуют');
});
