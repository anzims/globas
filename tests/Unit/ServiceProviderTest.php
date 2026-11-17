<?php

declare(strict_types=1);

use Anzims\Globas\GlobasServiceProvider;

it('регистрирует провайдер пакета', function () {
    expect($this->app->getLoadedProviders())->toHaveKey(GlobasServiceProvider::class);
});

it('сливает конфиг пакета в приложение', function () {
    expect(config('globas'))->toBeArray()
        ->and(config('globas.base_url'))->toBe('https://restapi.credinform.ru')
        ->and(config('globas.cache.prefix'))->toBe('globas:v1')
        ->and(config('globas.views.prefix'))->toBe('globas')
        ->and(config('globas.blocks.suspended_accounts.order_mode'))->toBe('manual');
});

it('берёт учётные данные только из конфига', function () {
    expect(config('globas.auth'))->toHaveKeys(['user', 'password'])
        ->and(config('globas.auth.user'))->toBe('test-user')
        ->and(config('globas.auth.password'))->toBe('test-password');
});

it('регистрирует вьюхи и переводы пакета', function () {
    $hints = $this->app['view']->getFinder()->getHints();

    expect($hints)->toHaveKey('globas');
    expect($this->app['translator']->getLoader()->namespaces())->toHaveKey('globas');
});
