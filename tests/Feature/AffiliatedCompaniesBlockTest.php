<?php

declare(strict_types=1);

use Anzims\Globas\Data\AffiliatedCompanies;
use Anzims\Globas\Data\AffiliationReason;
use Anzims\Globas\Livewire\AffiliatedCompaniesBlock;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Синтетические аффилированные компании: реальных ИНН, названий и адресов
 * в файле нет. Форма пяти групп и карточки сверена с живым ответом.
 */

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function affiliatedCompanyRow(array $overrides = []): array
{
    return array_merge([
        'companyId' => 'aff-guid',
        'captionName' => 'ООО «Пример»',
        'name' => 'Общество с ограниченной ответственностью «Пример»',
        'taxNumber' => '7100000001',
        'registrationNumber' => '1027400000001',
        'statisticalNumber' => '00000001',
        'legalForm' => ['shortName' => 'ООО', 'name' => 'Общество с ограниченной ответственностью'],
        'status' => ['isActive' => true, 'name' => 'Действующее', 'code' => 0],
        'country' => ['code' => 'RU', 'name' => 'Россия'],
        'foundationDateFloat' => ['year' => 2004, 'month' => 11, 'day' => 5, 'date' => '2004-11-05T00:00:00'],
    ], $overrides);
}

/**
 * @return array<string, mixed>
 */
function affiliatedPayload(): array
{
    return [
        'affToManagersSharesByNaturalPersonsList' => [
            affiliatedCompanyRow([
                'captionName' => 'ООО «Первый»',
                'affiliatedNaturalPersonList' => [[
                    'lastNameRu' => 'ИВАНОВ',
                    'firstNameRu' => 'ИВАН',
                    'patronymicRu' => 'ИВАНОВИЧ',
                    'taxNumber' => '7100000002',
                    'contributionPercent' => 100.0,
                ]],
            ]),
        ],
        'affToManagingCompanyList' => [
            affiliatedCompanyRow([
                'captionName' => 'ООО «Второй»',
                'affiliatedCompanyList' => [[
                    'captionName' => 'ООО «Управляющая»',
                    'taxNumber' => '7100000003',
                    'contributionPercent' => 0.0,
                ]],
            ]),
        ],
        'affToShareholdersLegalPersonsList' => [
            affiliatedCompanyRow([
                'captionName' => 'ООО «Третий»',
                'affiliatedCompanyList' => [[
                    'captionName' => 'ООО «Акционер»',
                    'taxNumber' => '7100000004',
                    'contributionPercent' => 46.5,
                ]],
            ]),
        ],
        'affToLiquidatorOrBankruptcyAdminList' => [
            affiliatedCompanyRow([
                'captionName' => 'ООО «Четвёртый»',
                'status' => ['isActive' => false, 'name' => 'Ликвидировано', 'code' => 1],
                'liquidationDateFloat' => ['year' => 2008, 'date' => '2008-01-01T00:00:00'],
            ]),
        ],
        'affUnderAdministrationList' => [
            affiliatedCompanyRow(['captionName' => 'ООО «Пятый»']),
        ],
    ];
}

it('мапит пять групп и считает действующих и прекративших', function () {
    $affiliated = AffiliatedCompanies::fromArray(affiliatedPayload());

    expect($affiliated->hasData)->toBeTrue()
        ->and($affiliated->groups)->toHaveCount(5)
        ->and($affiliated->totalCount())->toBe(5)
        ->and($affiliated->activeCount())->toBe(4)
        ->and($affiliated->ceasedCount())->toBe(1)
        ->and($affiliated->line())->toBe('Аффилированные: 5 — действующих 4, прекративших 1')
        ->and($affiliated->groupsLine())->toBe(
            'Физлица — 1; Управляющие компании — 1; Участники-юрлица — 1; '
            .'Ликвидаторы и арбитражные управляющие — 1; Под управлением компании — 1',
        );
});

it('нормализует ФИО причины, а нулевую и пустую долю скрывает', function () {
    $affiliated = AffiliatedCompanies::fromArray(affiliatedPayload());

    $person = $affiliated->groups[0]->items[0]->reasons[0];
    $zero = $affiliated->groups[1]->items[0]->reasons[0];
    $share = $affiliated->groups[2]->items[0]->reasons[0];

    expect($person->name)->toBe('Иванов Иван Иванович')
        ->and($person->shareText())->toBe('100 %')
        ->and($zero->shareText())->toBeNull()
        ->and($zero->label())->toBe('ООО «Управляющая»')
        ->and($share->shareText())->toBe('46,5 %');
});

it('доля 0 и null не показывается', function () {
    expect((new AffiliationReason(share: 0.0))->shareText())->toBeNull()
        ->and((new AffiliationReason(share: null))->shareText())->toBeNull()
        ->and((new AffiliationReason(share: 0.01))->shareText())->toBe('0,01 %');
});

it('различает «не найдено» и «данных нет»', function () {
    $none = AffiliatedCompanies::fromArray(['affToManagingCompanyList' => []]);
    $missing = AffiliatedCompanies::fromArray([]);

    expect($none->hasData)->toBeTrue()
        ->and($none->line())->toBe('Аффилированные компании не найдены')
        ->and($none->groupsLine())->toBeNull()
        ->and($missing->hasData)->toBeFalse()
        ->and($missing->line())->toBe('Данные об аффилированных компаниях отсутствуют');
});

it('оба вида выводят сводку, группы и основания', function () {
    $section = AffiliatedCompanies::fromArray(affiliatedPayload());

    $compact = Blade::render('<x-globas::affiliated :section="$section" variant="compact" />', ['section' => $section]);
    $cards = Blade::render('<x-globas::affiliated :section="$section" variant="cards" />', ['section' => $section]);

    expect($compact)->toContain('Аффилированные')
        ->and($compact)->toContain('ООО «Первый»')
        ->and($compact)->toContain('7100000001')
        ->and($cards)->toContain('Физлица — 1')
        ->and($cards)->toContain('Основание: Иванов Иван Иванович (100 %)')
        ->and($cards)->toContain('ликвидирована 01.01.2008');
});

it('в группе показываются только первые десять записей', function () {
    $rows = [];

    for ($index = 1; $index <= 12; $index++) {
        $rows[] = affiliatedCompanyRow(['captionName' => 'ООО «Компания '.$index.'»']);
    }

    $section = AffiliatedCompanies::fromArray(['affToManagingCompanyList' => $rows]);

    $html = Blade::render('<x-globas::affiliated :section="$section" variant="cards" />', ['section' => $section]);

    expect($section->groups[0]->shown())->toHaveCount(10)
        ->and($section->groups[0]->hiddenCount())->toBe(2)
        ->and($html)->toContain('Показаны первые 10 из 12.')
        ->and($html)->not->toContain('ООО «Компания 11»');
});

it('блок всегда передаёт явный список affiliationTypes', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/AffiliatedCompanies*' => dataResponse(affiliatedPayload()),
    ]);

    Livewire::test(AffiliatedCompaniesBlock::class, ['inn' => '7100000000'])
        ->assertSee('wire:init="load"', false)
        ->call('load')
        ->assertSee('Аффилированные: 5');

    expect(sentTimes('CompanyInformation/AffiliatedCompanies'))->toBe(1);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => array_key_exists('affiliationTypes', $data));

    expect($body['affiliationTypes'])->toBe(AffiliatedCompanies::AFFILIATION_TYPES)
        ->and($body['companyId'])->toBe('company-guid')
        ->and($body)->not->toHaveKey('limit');
});

it('пустой ответ API показывает отсутствие данных', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/AffiliatedCompanies*' => Http::response(['commentRu' => 'Успешно']),
    ]);

    Livewire::test(AffiliatedCompaniesBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSet('state', 'empty')
        ->assertSee('Данные об аффилированных компаниях отсутствуют');
});
