<?php

declare(strict_types=1);

use Anzims\Globas\Livewire\ServicePage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

/*
 * Служебная страница пакета: состояние учётной записи без секретов.
 * В пакете нет ни `layouts.app`, ни маршрута тестовой страницы: layout
 * берётся из конфига, ссылка на тест — только при наличии маршрута.
 */

it('рендерит карточки страницы и не выводит секреты', function () {
    Http::fake();

    Livewire::test(ServicePage::class)
        ->assertSee('Глобас — служебная страница')
        ->assertSee('Состояние')
        ->assertSee('Подписка')
        ->assertSee('Тарифный период')
        ->assertSee('Заказы')
        ->assertSee('Токен')
        ->assertSee((string) config('globas.base_url'))
        ->assertDontSee((string) config('globas.auth.user'))
        ->assertDontSee((string) config('globas.auth.password'));

    Http::assertNothingSent();
});

it('ссылка на тестовую страницу — только при наличии маршрута', function () {
    expect(Route::has('globas.test'))->toBeFalse();

    Livewire::test(ServicePage::class)
        ->assertDontSee('Тестовая страница');

    Route::get('/globas-test', static fn (): string => 'ok')->name('globas.test');

    Livewire::test(ServicePage::class)
        ->assertSee('Тестовая страница')
        ->assertSee('/globas-test', false);
});

it('обновление токена запрашивает его и не показывает значение', function () {
    Http::fake(tokenResponse('secret-token-value'));

    Livewire::test(ServicePage::class)
        ->call('refreshToken')
        ->assertSet('tokenError', null)
        ->assertSet('tokenRefreshed', true)
        ->assertSee('Токен обновлён')
        ->assertDontSee('secret-token-value');

    expect(sentTimes('GetAccessKey'))->toBe(1);
});
