<?php

declare(strict_types=1);

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\GlobasManager;
use Anzims\Globas\Jobs\WarmCompanyDataJob;
use Anzims\Globas\Sections\CompanyResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

it('команда прогрева ставит job с нужными секциями', function () {
    Queue::fake();

    $this->artisan('globas:warm', ['--inn' => '7100000000', '--sections' => 'basic_information,balance'])
        ->assertExitCode(0);

    Queue::assertPushed(WarmCompanyDataJob::class, fn (WarmCompanyDataJob $job): bool => $job->sections === ['basic_information', 'balance']);
});

it('команда прогрева требует --inn', function () {
    Queue::fake();

    $this->artisan('globas:warm')->assertExitCode(1);
    Queue::assertNotPushed(WarmCompanyDataJob::class);
});

it('прогревает только холодные секции из списка', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*BasicInformation*' => dataResponse(['shortName' => 'ООО «Ромашка»']),
        '*CompanyInformation/BalanceSheets*' => dataResponse(['balanceSheetList' => []]),
    ]);

    app(GlobasManager::class)->basicInformation('7100000000');
    $before = sentTimes('BasicInformation');

    (new WarmCompanyDataJob('7100000000', null, ['basic_information', 'balance']))->handle(
        app(CompanyResolver::class),
        app(GlobasClient::class),
        app(SectionCache::class),
    );

    expect(sentTimes('BasicInformation'))->toBe($before)
        ->and(sentTimes('CompanyInformation/BalanceSheets'))->toBe(1);
});

it('без списка греет все секции, но не диагностические', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/*' => dataResponse(['ok' => true]),
        '*Report/CriteriaReport/GetData*' => dataResponse(['ok' => true]),
    ]);

    (new WarmCompanyDataJob('7100000000'))->handle(
        app(CompanyResolver::class),
        app(GlobasClient::class),
        app(SectionCache::class),
    );

    expect(sentTimes('CompanyInformation/BasicInformation'))->toBe(1)
        ->and(sentTimes('Subscription/GetInfo'))->toBe(0)
        ->and(sentTimes('Order/'))->toBe(0);
});
