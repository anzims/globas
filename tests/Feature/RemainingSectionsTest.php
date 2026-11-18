<?php

declare(strict_types=1);

use Anzims\Globas\GlobasManager;
use Anzims\Globas\Livewire\ArbitrageBlock;
use Anzims\Globas\Livewire\BalanceBlock;
use Anzims\Globas\Livewire\CriteriaReportBlock;
use Anzims\Globas\Livewire\FoundersBlock;
use Anzims\Globas\Livewire\LeasingBlock;
use Anzims\Globas\Livewire\RecommendedListsBlock;
use Anzims\Globas\Livewire\SubscriptionBlock;
use Anzims\Globas\Livewire\SuspendedAccountsBlock;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $data
 */
function fakeSection(string $path, array $data): void
{
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*'.$path.'*' => dataResponse($data),
    ]);
}

it('мапит учредителей: физлица и компании', function () {
    fakeSection('ShareholdersByCredinform', [
        'naturalPersonList' => [
            ['lastNameRu' => 'Иванов', 'firstNameRu' => 'Иван', 'patronymicRu' => 'Иванович', 'share' => '60'],
        ],
        'companyList' => [
            ['name' => 'ООО «Инвест»', 'share' => '40', 'country' => ['code' => 'RU']],
        ],
    ]);

    $founders = app(GlobasManager::class)->founders('7100000000');

    expect($founders?->items)->toHaveCount(2)
        ->and($founders?->items[0]->name)->toBe('Иванов Иван Иванович')
        ->and($founders?->items[1]->type)->toBe('company')
        ->and($founders?->current())->toHaveCount(2);
});

it('считает выручку, прибыль и ОС по кодам строк', function () {
    fakeSection('CompanyInformation/BalanceSheets', [
        'balanceSheetList' => [[
            'accountClosingDate' => '2024-12-31T00:00:00',
            'currency' => ['currencyCode' => 'RUB'],
            'balanceSheetValueList' => [
                ['item' => ['codeLine' => 2110], 'value' => '16700000'],
                ['item' => ['codeLine' => 2400], 'value' => '-48000'],
                ['item' => ['codeLine' => 1150], 'value' => '2500000'],
            ],
        ]],
    ]);

    $latest = app(GlobasManager::class)->balanceSheets('7100000000')?->latest();

    expect($latest?->year)->toBe(2024)
        ->and($latest?->revenue?->short())->toBe('16,70 млн')
        ->and($latest?->profit?->isNegative())->toBeTrue()
        ->and($latest?->fixedAssets?->short())->toBe('2,50 млн');
});

it('сводит арбитраж по роли и банкротству', function () {
    fakeSection('ArbitrageStatistics', [
        'arbitrationStatistics' => [
            ['year' => 2024, 'arbitrageSideCommonType' => 'В качестве ответчика', 'caseCount' => 2, 'caseSum' => '1000'],
            ['year' => 2023, 'arbitrageSideCommonType' => 'В качестве ответчика', 'arbitrageCaseType' => 'О несостоятельности (банкротстве) организаций и граждан', 'caseCount' => 1, 'caseSum' => '500'],
        ],
    ]);

    $arbitrage = app(GlobasManager::class)->arbitrage('7100000000');

    expect($arbitrage?->asDefendant())->toBe(['count' => 3, 'sum' => 1500.0])
        ->and($arbitrage?->bankruptcy())->toBe(['count' => 1, 'sum' => 500.0]);
});

it('сортирует рекомендованные списки по степени риска', function () {
    fakeSection('RecommendedLists', [
        'listOfRecommendedLists' => [
            ['typeListKey' => 'Positive', 'listName' => 'Надёжный'],
            ['typeListKey' => 'Negative', 'listName' => 'Риски', 'rowList' => [
                ['fieldList' => [['fieldName' => 'Причина', 'fieldValue' => 'Суд']]],
            ]],
        ],
    ]);

    $lists = app(GlobasManager::class)->recommendedLists('7100000000');

    expect($lists?->items[0]->name)->toBe('Риски')
        ->and($lists?->items[0]->fields[0]->value)->toBe('Суд');
});

it('мапит критерии ФНС по группам', function () {
    fakeSection('Report/CriteriaReport/GetData', [
        'groups' => [['name' => 'Критерий А', 'comment' => 'есть']],
    ]);

    $report = app(GlobasManager::class)->criteriaReport('7100000000');

    expect($report?->groups[0]->items[0]->name)->toBe('Критерий А');
});

it('шаблон критериев переопределяется конфигом', function () {
    config(['globas.defaults.criteria_template' => 'custom-template']);

    fakeSection('Report/CriteriaReport/GetData', ['groups' => [['name' => 'Критерий А']]]);

    app(GlobasManager::class)->criteriaReport('7100000000');

    $request = collect(Http::recorded())
        ->first(fn (array $pair): bool => str_contains($pair[0]->url(), 'CriteriaReport'))[0];

    expect($request->data()['templateId'])->toBe('custom-template');
});

it('шаблон критериев берётся из GLOBAS_CRITERIA_TEMPLATE', function () {
    putenv('GLOBAS_CRITERIA_TEMPLATE=env-template');

    $config = require __DIR__.'/../../config/globas.php';

    expect($config['defaults']['criteria_template'])->toBe('env-template');

    putenv('GLOBAS_CRITERIA_TEMPLATE');
});

it('мапит решения о приостановлении счетов', function () {
    fakeSection('DecisionsAboutSuspendedBankAccounts', [
        'isDataExists' => true,
        'isDecisionsExist' => true,
        'lastUpdateDate' => '2026-01-01T00:00:00',
        'decisionsAboutSuspendedBankAccountsList' => [
            ['decisionDate' => '2026-01-02T00:00:00', 'decisionNumber' => '12-3'],
        ],
    ]);

    $section = app(GlobasManager::class)->suspendedAccounts('7100000000');

    expect($section?->isEmpty())->toBeFalse()
        ->and($section?->decisions[0]->number)->toBe('12-3');
});

it('мапит подписку без компании', function () {
    Http::fake(tokenResponse() + [
        '*Subscription/GetInfo*' => Http::response(['subscription' => ['objectsRemaining' => 42]]),
    ]);

    expect(app(GlobasManager::class)->subscription()->objectsRemaining)->toBe(42);
});

it('держит полный текст лизинга отдельно и санитизирует HTML', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*NotificationsLease*' => dataResponse(['notificationList' => [
            ['notificationType' => 'Договор лизинга', 'notificationDate' => '2025-01-01T00:00:00', 'notificationIdentifier' => 'id-1'],
        ]]),
        '*NotificationsFullText*' => dataResponse(['notificationText' => '<p>Текст</p><script>alert(1)</script>']),
    ]);

    $component = Livewire::test(LeasingBlock::class, ['inn' => '7100000000'])->call('load');

    expect(sentTimes('NotificationsFullText'))->toBe(0);

    $component->call('showFullText', 'id-1', 'src-1')
        ->assertSee('Показать полный текст', false)
        ->assertSee('Текст', false)
        ->assertDontSee('<script>', false);

    $component->call('showFullText', 'id-1', 'src-1');

    expect(sentTimes('NotificationsFullText'))->toBe(1);
});

it('диагностический блок подписки выключен и не делает запросов', function () {
    Http::fake();

    Livewire::test(SubscriptionBlock::class, ['inn' => '7100000000'])
        ->assertSet('state', 'disabled');

    expect(Http::recorded())->toBeEmpty();
});

it('подписку можно включить конфигом', function () {
    config(['globas.blocks.enabled.subscription' => true]);

    Http::fake(tokenResponse() + [
        '*Subscription/GetInfo*' => Http::response(['subscription' => ['objectsRemaining' => 42]]),
    ]);

    Livewire::test(SubscriptionBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('42');
});

it('каждый блок показывает данные после загрузки', function (string $block, string $path, array $data, string $expected) {
    fakeSection($path, $data);

    Livewire::test($block, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee($expected);
})->with([
    'founders' => [FoundersBlock::class, 'ShareholdersByCredinform', [
        'naturalPersonList' => [['lastNameRu' => 'Иванов', 'firstNameRu' => 'Иван', 'share' => '60']],
    ], 'Иванов Иван'],
    'balance' => [BalanceBlock::class, 'CompanyInformation/BalanceSheets', [
        'balanceSheetList' => [[
            'accountClosingDate' => '2024-12-31T00:00:00',
            'balanceSheetValueList' => [['item' => ['codeLine' => 2110], 'value' => '16700000']],
        ]],
    ], '16,70 млн'],
    'arbitrage' => [ArbitrageBlock::class, 'ArbitrageStatistics', [
        'arbitrationStatistics' => [['year' => 2024, 'arbitrageSideCommonType' => 'В качестве ответчика', 'caseCount' => 2, 'caseSum' => '1000']],
    ], '2 дел'],
    'recommended' => [RecommendedListsBlock::class, 'RecommendedLists', [
        'listOfRecommendedLists' => [['typeListKey' => 'Negative', 'listName' => 'Риски']],
    ], 'Риски'],
    'criteria' => [CriteriaReportBlock::class, 'Report/CriteriaReport/GetData', [
        'groups' => [['name' => 'Критерий А']],
    ], 'Критерий А'],
    'suspended' => [SuspendedAccountsBlock::class, 'DecisionsAboutSuspendedBankAccounts', [
        'isDataExists' => true,
        'isDecisionsExist' => true,
        'decisionsAboutSuspendedBankAccountsList' => [['decisionDate' => '2026-01-02T00:00:00']],
    ], 'Решений: 1'],
    'lizing' => [LeasingBlock::class, 'NotificationsLease', [
        'notificationList' => [['notificationType' => 'Договор лизинга', 'notificationDate' => '2025-01-01T00:00:00']],
    ], 'Договор лизинга'],
]);

it('закэшированный блок остальных секций не делает HTTP', function () {
    fakeSection('CompanyInformation/BalanceSheets', [
        'balanceSheetList' => [[
            'accountClosingDate' => '2024-12-31T00:00:00',
            'balanceSheetValueList' => [['item' => ['codeLine' => 2110], 'value' => '16700000']],
        ]],
    ]);

    app(GlobasManager::class)->balanceSheets('7100000000');
    $before = sentTimes('BalanceSheets');

    Livewire::test(BalanceBlock::class, ['inn' => '7100000000'])
        ->assertSee('16,70 млн');

    expect(sentTimes('BalanceSheets'))->toBe($before);
});
