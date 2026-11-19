<?php

declare(strict_types=1);

use Anzims\Globas\Data\BankruptcyNotifications;
use Anzims\Globas\Livewire\BankruptcyBlock;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Синтетические сообщения о банкротстве: реальных компаний, номеров дел и
 * ИНН в файле нет. Форма обоих каналов сверена с живыми ответами.
 */

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bankruptcyRow(array $overrides = []): array
{
    return array_merge([
        'notificationTypeGroup' => 'Сведения о получении требования кредитора',
        'notificationTypeGroupKey' => 'ReceiptOfCreditorsClaim',
        'notificationSideList' => [[
            'sideGroup' => 'Должник',
            'sideGroupKey' => 'Debtor',
            'side' => 'Должник',
            'sideKey' => 'Debtor',
        ]],
        'notificationNumber' => '00000001',
        'notificationText' => "Первая строка\r\nВторая строка",
        'notificationIdentifier' => '11111111-1111-1111-1111-111111111111',
        'notificationDate' => '2026-10-21T00:00:00',
        'notificationType' => 'Сведения о получении требования кредитора',
        'notificationSource' => 'ЕФРСБ',
        'notificationSourceId' => 304,
    ], $overrides);
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function bankruptcyPayload(array $rows, ?int $total = null): array
{
    return [
        'totalCount' => $total ?? count($rows),
        'notificationList' => $rows,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function kommersantRow(array $overrides = []): array
{
    return array_merge([
        'notificationNumber' => '36030014199',
        'notificationText' => 'Решением Арбитражного суда объявлены торги.',
        'notificationIdentifier' => '22222222-2222-2222-2222-222222222222',
        'notificationDate' => '2024-09-21T00:00:00',
        'notificationType' => 'О проведении торгов по продаже предприятия должника',
        'notificationTypeKey' => 'HoldingTenderOnSaleOfDebtorsEnterprisePropertyAndOnTenderingResults',
        'notificationSource' => 'Коммерсантъ',
        'notificationSourceId' => 44,
    ], $overrides);
}

it('мапит сообщение: стороны, источник, аннулирование и годы', function () {
    $notifications = BankruptcyNotifications::fromArray(bankruptcyPayload([
        bankruptcyRow(),
        bankruptcyRow([
            'notificationNumber' => '00000002',
            'notificationDate' => '2018-03-05T00:00:00',
            'annulatedNotificationNumber' => '00000001',
            'notificationSource' => 'Федресурс',
            'notificationSourceId' => 319,
        ]),
    ], total: 27));

    expect($notifications->hasData)->toBeTrue()
        ->and($notifications->count())->toBe(27)
        ->and($notifications->items[0]->sides)->toBe(['Должник'])
        ->and($notifications->items[0]->summary())->toBe('Первая строка Вторая строка')
        ->and($notifications->items[1]->annuls)->toBe('00000001')
        ->and($notifications->items[1]->source)->toBe('Федресурс')
        ->and($notifications->years())->toBe(['from' => 2018, 'to' => 2026])
        ->and($notifications->line())->toBe('Сообщений о банкротстве: 27 за 2018–2026');
});

it('у сообщения «Коммерсанта» подпись берётся из типа', function () {
    $notifications = BankruptcyNotifications::fromArray(bankruptcyPayload([kommersantRow()]));

    expect($notifications->items[0]->typeLabel())->toBe('О проведении торгов по продаже предприятия должника')
        ->and($notifications->items[0]->sourceLabel())->toBe('Коммерсантъ')
        ->and($notifications->items[0]->sides)->toBe([]);
});

it('нулевой totalCount — сообщений нет, отсутствие data — данных нет', function () {
    $zero = BankruptcyNotifications::fromArray(['totalCount' => 0]);
    $missing = BankruptcyNotifications::fromArray([]);

    expect($zero->hasData)->toBeTrue()
        ->and($zero->line())->toBe('Сообщений о банкротстве нет')
        ->and($missing->hasData)->toBeFalse()
        ->and($missing->line())->toBe('Данные о банкротстве отсутствуют');
});

it('оба вида выводят сводку и записи', function () {
    $section = BankruptcyNotifications::fromArray(bankruptcyPayload([bankruptcyRow()]));

    $compact = Blade::render('<x-globas::bankruptcy :section="$section" variant="compact" />', ['section' => $section]);
    $cards = Blade::render('<x-globas::bankruptcy :section="$section" variant="cards" />', ['section' => $section]);

    expect($compact)->toContain('Банкротство')
        ->and($compact)->toContain('Сообщений о банкротстве: 1')
        ->and($compact)->toContain('Коммерсантъ (второй канал)')
        ->and($cards)->toContain('21.10.2026')
        ->and($cards)->toContain('Сведения о получении требования кредитора');
});

it('основной запрос всегда ограничен стороной «Должник»', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/NotificationsBankruptcy*' => dataResponse(bankruptcyPayload([bankruptcyRow()])),
    ]);

    Livewire::test(BankruptcyBlock::class, ['inn' => '7100000000'])
        ->assertSee('wire:init="load"', false)
        ->call('load')
        ->assertSee('Сообщений о банкротстве: 1');

    expect(sentTimes('NotificationsBankruptcy'))->toBe(1);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => ($data['sideGroups'] ?? null) === ['Debtor']);

    expect($body['companyId'])->toBe('company-guid')
        ->and($body['limit'])->toBe(500)
        ->and($body)->not->toHaveKey('notificationTypeGroups');
});

it('нулевой totalCount показывается как «сообщений нет»', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/NotificationsBankruptcy*' => dataResponse(['totalCount' => 0]),
    ]);

    Livewire::test(BankruptcyBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('Сообщений о банкротстве нет');
});

it('второй канал грузится отдельно телом с notificationTypes', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*NotificationsBankruptcyKommersant*' => dataResponse(bankruptcyPayload([kommersantRow()])),
        '*CompanyInformation/NotificationsBankruptcy*' => dataResponse(bankruptcyPayload([bankruptcyRow()])),
    ]);

    Livewire::test(BankruptcyBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('Показать сообщения «Коммерсантъ»')
        ->call('loadKommersant')
        ->assertSet('kommersantState', 'ready')
        ->assertSee('36030014199');

    $mainCalls = collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), 'NotificationsBankruptcy')
            && ! str_contains($pair[0]->url(), 'Kommersant'))
        ->count();

    expect(sentTimes('NotificationsBankruptcyKommersant'))->toBe(1)
        ->and($mainCalls)->toBe(1);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => array_key_exists('notificationTypes', $data));

    expect($body['notificationTypes'])->toBeNull()
        ->and($body['companyId'])->toBe('company-guid')
        ->and($body)->not->toHaveKey('sideGroups');
});
