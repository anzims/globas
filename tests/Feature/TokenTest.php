<?php

declare(strict_types=1);

use Anzims\Globas\Client\CachedAccessTokenProvider;
use Anzims\Globas\Client\HttpClientSettings;
use Anzims\Globas\Contracts\AccessTokenProvider;
use Anzims\Globas\Exceptions\AuthenticationException;
use Anzims\Globas\GlobasManager;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

it('берёт токен из кэша: повторный вызов не делает HTTP', function () {
    Http::fake(tokenResponse('token-1'));

    $provider = app(AccessTokenProvider::class);

    expect($provider->token())->toBe('token-1')
        ->and($provider->token())->toBe('token-1')
        ->and(sentTimes('GetAccessKey'))->toBe(1);
});

it('на 401 сбрасывает токен и повторяет запрос ровно один раз', function () {
    Http::fake([
        '*GetAccessKey*' => Http::sequence()
            ->push(['accessKey' => 'token-1'])
            ->push(['accessKey' => 'token-2']),
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*BasicInformation*' => Http::sequence()
            ->pushStatus(401)
            ->push(['data' => ['shortName' => 'ООО «Ромашка»']]),
    ]);

    $data = app(GlobasManager::class)->basicInformation('7100000000');

    expect($data?->shortName)->toBe('ООО «Ромашка»')
        ->and(sentTimes('BasicInformation'))->toBe(2)
        ->and(sentTimes('GetAccessKey'))->toBe(2);
});

it('403 — запрет доступа, а не протухший токен', function () {
    Http::fake([
        '*GetAccessKey*' => Http::response(['accessKey' => 'token-1']),
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*BasicInformation*' => Http::response(['commentRu' => 'Доступ запрещён'], 403),
    ]);

    expect(fn () => app(GlobasManager::class)->basicInformation('7100000000'))
        ->toThrow(AuthenticationException::class);

    expect(sentTimes('GetAccessKey'))->toBe(1)
        ->and(sentTimes('BasicInformation'))->toBe(1);
});

it('без учётных данных падает до HTTP', function () {
    Http::fake();

    $provider = new CachedAccessTokenProvider(
        http: app(Factory::class),
        cache: cache()->store('array'),
        settings: new HttpClientSettings,
        cacheKey: 'globas:v1:token',
        baseUrl: 'https://restapi.credinform.ru',
        apiVersion: '1.9',
        user: '',
        password: '',
    );

    expect(fn () => $provider->token())->toThrow(AuthenticationException::class);
    expect(Http::recorded())->toBeEmpty();
});
