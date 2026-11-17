<?php

declare(strict_types=1);

use Anzims\Globas\Enums\OrderPeriod;
use Anzims\Globas\Enums\OrderStatus;
use Anzims\Globas\GlobasManager;
use Anzims\Globas\Jobs\RefreshArrestsJob;
use Anzims\Globas\Livewire\SuspendedAccountsBlock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function fakeArrests(): void
{
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*DecisionsAboutSuspendedBankAccounts*' => dataResponse([
            'isDataExists' => true,
            'isDecisionsExist' => true,
            'decisionsAboutSuspendedBankAccountsList' => [['decisionDate' => '2026-01-02T00:00:00']],
        ]),
        '*PutArrestsOfAccounts*' => Http::response(['orderGuid' => 'order-1']),
        '*Order/GetList*' => Http::response(['orderList' => [
            ['orderGuid' => 'order-1', 'orderStatus' => 'Processing'],
        ]]),
    ]);
}

it('по умолчанию manual: ничего не заказывает и не ставит job', function () {
    Queue::fake();
    Http::fake();

    Livewire::test(SuspendedAccountsBlock::class, ['inn' => '7100000000']);

    Queue::assertNotPushed(RefreshArrestsJob::class);
    expect(Http::recorded())->toBeEmpty();
});

it('manual ставит job только по кнопке и без HTTP в запросе', function () {
    fakeArrests();
    Queue::fake();

    // Секция уже в кэше: блок показывает данные и кнопку, но ничего не заказывает.
    app(GlobasManager::class)->suspendedAccounts('7100000000');
    $before = sentTimes('PutArrestsOfAccounts');

    Livewire::test(SuspendedAccountsBlock::class, ['inn' => '7100000000'])
        ->assertSee('Обновить справку', false)
        ->call('refresh')
        ->assertSet('refreshQueued', true);

    Queue::assertPushed(RefreshArrestsJob::class, 1);
    expect(sentTimes('PutArrestsOfAccounts'))->toBe($before);
});

it('auto ставит job при монтировании', function () {
    Queue::fake();
    Http::fake();

    Livewire::test(SuspendedAccountsBlock::class, ['inn' => '7100000000', 'orderMode' => 'auto']);

    Queue::assertPushed(RefreshArrestsJob::class, 1);
});

it('never не даёт обновлять и не показывает кнопку', function () {
    Queue::fake();
    Http::fake();

    Livewire::test(SuspendedAccountsBlock::class, ['inn' => '7100000000', 'orderMode' => 'never'])
        ->call('refresh')
        ->assertDontSee('Обновить справку', false);

    Queue::assertNotPushed(RefreshArrestsJob::class);
});

it('проп сильнее конфига в обе стороны', function () {
    Queue::fake();
    Http::fake();

    config(['globas.blocks.suspended_accounts.order_mode' => 'never']);
    Livewire::test(SuspendedAccountsBlock::class, ['inn' => '7100000000', 'orderMode' => 'auto']);
    Queue::assertPushed(RefreshArrestsJob::class, 1);

    Queue::fake();
    config(['globas.blocks.suspended_accounts.order_mode' => 'auto']);
    Livewire::test(SuspendedAccountsBlock::class, ['inn' => '7100000000', 'orderMode' => 'never']);
    Queue::assertNotPushed(RefreshArrestsJob::class);
});

it('job заказывает справку и ставит опрос с задержкой, без sleep', function () {
    fakeArrests();
    Queue::fake();

    (new RefreshArrestsJob('7100000000'))->handle(app(GlobasManager::class));

    expect(sentTimes('PutArrestsOfAccounts'))->toBe(1);

    Queue::assertPushed(RefreshArrestsJob::class, fn (RefreshArrestsJob $job): bool => $job->poll === 1);
});

it('кулдаун не даёт заказать справку повторно', function () {
    fakeArrests();
    Queue::fake();

    Cache::put('globas:arrests:cooldown:'.sha1('7100000000'), true, 300);

    (new RefreshArrestsJob('7100000000'))->handle(app(GlobasManager::class));

    expect(sentTimes('PutArrestsOfAccounts'))->toBe(0);
});

it('готовый заказ обновляет секцию и снимает отметку', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*Order/GetList*' => Http::response(['orderList' => [
            ['orderGuid' => 'order-1', 'orderStatus' => 'Ready'],
        ]]),
        '*DecisionsAboutSuspendedBankAccounts*' => dataResponse([
            'isDataExists' => true,
            'isDecisionsExist' => true,
            'decisionsAboutSuspendedBankAccountsList' => [['decisionDate' => '2026-02-02T00:00:00']],
        ]),
    ]);
    Queue::fake();

    Cache::put('globas:arrests:order:'.sha1('7100000000'), 'order-1', 86400);

    (new RefreshArrestsJob('7100000000', null, 1))->handle(app(GlobasManager::class));

    expect(sentTimes('DecisionsAboutSuspendedBankAccounts'))->toBe(1)
        ->and(Cache::has('globas:arrests:order:'.sha1('7100000000')))->toBeFalse();

    Queue::assertNotPushed(RefreshArrestsJob::class);
});

it('400 с commentRu — типизированный отказ, а не исключение', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*PutArrestsOfAccounts*' => Http::response(['commentRu' => 'Справку уже заказывали сегодня'], 400),
    ]);

    $result = app(GlobasManager::class)->createArrestsOrder('7100000000');

    expect($result?->isAccepted())->toBeFalse()
        ->and($result?->alreadyOrdered())->toBeTrue();
});

it('читает заказы и статус из списка', function () {
    Http::fake(tokenResponse() + [
        '*Order/GetList*' => Http::response(['orderList' => [
            ['orderGuid' => 'order-1', 'orderStatus' => 'Ready'],
        ]]),
    ]);

    $manager = app(GlobasManager::class);

    expect($manager->orders(OrderPeriod::Day))->toHaveCount(1)
        ->and($manager->orderStatus('order-1'))->toBe(OrderStatus::Ready)
        ->and($manager->orderStatus('order-x'))->toBe(OrderStatus::Unknown);
});
