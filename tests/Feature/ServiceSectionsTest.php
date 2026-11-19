<?php

declare(strict_types=1);

use Anzims\Globas\Contracts\AccessTokenProvider;
use Anzims\Globas\Data\SubscriptionInfo;
use Anzims\Globas\Data\TariffPeriod;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\GlobasManager;
use Anzims\Globas\Livewire\OrdersBlock;
use Anzims\Globas\Livewire\TariffPeriodBlock;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Служебные секции: подписка, тарифный период и заказы. Это состояние
 * учётной записи Глобас, а не данные компании, поэтому блоки живут вне
 * `config('globas.blocks.enabled')`.
 */

it('подписки нет среди блоков карточки компании', function () {
    expect(array_key_exists('subscription', (array) config('globas.blocks.enabled')))->toBeFalse();
});

it('служебные эндпоинты подписки идут только GET', function () {
    expect(Endpoint::SubscriptionInfo->httpMethod())->toBe('GET')
        ->and(Endpoint::SubscriptionTariffPeriod->httpMethod())->toBe('GET')
        ->and(Endpoint::OrderList->httpMethod())->toBe('POST');
});

it('GetInfo запрашивается GET, без тела и без companyId', function () {
    Http::fake(tokenResponse() + [
        '*Subscription/GetInfo*' => Http::response(['subscription' => ['objectsRemaining' => 5]]),
    ]);

    app(GlobasManager::class)->refreshSubscription();

    Http::assertSent(function (Request $request): bool {
        return str_contains($request->url(), 'Subscription/GetInfo')
            && $request->method() === 'GET'
            && $request->body() === '';
    });
});

it('разбирает ответ подписки и не выносит токен', function () {
    $info = SubscriptionInfo::fromArray(['subscription' => [
        'startDateSubscription' => '2026-09-11T00:00:00',
        'endDateSubscription' => '2027-09-11T00:00:00',
        'startDateTariffPeriod' => '2026-11-11T00:00:00',
        'endDateTariffPeriod' => '2026-12-11T00:00:00',
        'active' => true,
        'name' => 'Стандартный',
        'monthCount' => 12,
        'objectsCount' => 30000,
        'objectsRemaining' => 27616,
        'companiesMonitoring' => 20000,
        'companiesMonitoringRemaining' => 19970,
        'accessKey' => 'secret-token',
    ]]);

    expect($info->tariffName)->toBe('Стандартный')
        ->and($info->statusLabel())->toBe('Активна')
        ->and($info->usedObjects())->toBe(2384)
        ->and($info->objectsLabel())->toBe('27616 из 30000 (92,1 %)')
        ->and($info->tariffPeriodEnd?->format('Y-m-d'))->toBe('2026-12-11')
        ->and($info)->not->toHaveProperty('accessKey');
});

it('разбирает список компаний тарифного периода', function () {
    $period = TariffPeriod::fromArray(['companyIdList' => ['a', 'b', '', 42]]);

    expect($period->count())->toBe(2)
        ->and($period->contains('a'))->toBeTrue()
        ->and($period->contains('c'))->toBeFalse()
        ->and($period->contains(null))->toBeFalse()
        ->and(TariffPeriod::fromArray([])->isEmpty())->toBeTrue();
});

it('тарифный период: компания найдена и входит в период', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow('company-guid')]]),
        '*Subscription/GetCompaniesTariffPeriod*' => Http::response(['companyIdList' => ['company-guid']]),
    ]);

    Livewire::test(TariffPeriodBlock::class)
        ->set('inn', '7100000000')
        ->call('check')
        ->assertSet('state', 'found')
        ->assertSet('included', true)
        ->assertSee('есть в тарифном периоде');

    expect(sentTimes('Subscription/GetCompaniesTariffPeriod'))->toBe(1);
});

it('тарифный период: компания не входит в период', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow('company-guid')]]),
        '*Subscription/GetCompaniesTariffPeriod*' => Http::response(['companyIdList' => ['other-guid']]),
    ]);

    Livewire::test(TariffPeriodBlock::class)
        ->set('inn', '7100000000')
        ->call('check')
        ->assertSet('included', false)
        ->assertSee('нет в тарифном периоде');
});

it('тарифный период: пустой ИНН не идёт в API', function () {
    Http::fake();

    Livewire::test(TariffPeriodBlock::class)
        ->set('inn', '  ')
        ->call('check')
        ->assertSet('state', 'error')
        ->assertSee('Укажите ИНН или ОГРН');

    expect(Http::recorded())->toBeEmpty();
});

it('заказы: список с типом, статусом, датой и компанией', function () {
    Http::fake(tokenResponse() + [
        '*Order/GetList*' => Http::response(['orderList' => [[
            'companyId' => 'company-guid',
            'orderDate' => '2026-11-19T06:40:17',
            'orderGuid' => 'order-guid',
            'orderType' => 'ArrestsOfAccounts',
            'orderStatus' => 'Ready',
            'points' => 0,
        ]]]),
    ]);

    Livewire::test(OrdersBlock::class)
        ->call('load')
        ->assertSee('Справка о блокировке счетов')
        ->assertSee('Готов')
        ->assertSee('19.11.2026 06:40')
        ->assertSee('company-guid')
        ->assertSee('Всего за период: 1');

    expect(sentTimes('Order/GetList'))->toBe(1);
});

it('заказы: переключение периода делает новый запрос', function () {
    Http::fake(tokenResponse() + [
        '*Order/GetList*' => Http::response(['orderList' => []]),
    ]);

    Livewire::test(OrdersBlock::class)
        ->call('setPeriod', 'month')
        ->assertSet('period', 'month')
        ->assertSee('Заказов за период нет');

    expect(sentTimes('Order/GetList'))->toBe(1);
});

it('заказы: неизвестный период игнорируется', function () {
    Http::fake();

    Livewire::test(OrdersBlock::class)
        ->call('setPeriod', 'century')
        ->assertSet('period', 'day');

    expect(Http::recorded())->toBeEmpty();
});

it('токен: срок виден, значение не раскрывается, forget() очищает', function () {
    Http::fake(tokenResponse('token-1'));

    $provider = app(AccessTokenProvider::class);
    $provider->token();

    $status = $provider->status();

    expect($status)->not->toBeNull()
        ->and($status?->receivedAt)->not->toBeNull()
        ->and($status?->expiresAt)->not->toBeNull()
        ->and($status?->statusLabel())->toBe('Действует')
        ->and($status?->remainingLabel())->not->toBeNull();

    $provider->forget();

    expect($provider->status())->toBeNull();
});
