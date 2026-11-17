<?php

declare(strict_types=1);

namespace Anzims\Globas\Tests;

use Anzims\Globas\GlobasServiceProvider;
use Anzims\Satura\SaturaServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Http;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            GlobasServiceProvider::class,
            SaturaServiceProvider::class,
            LivewireServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('g', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('globas.base_url', 'https://restapi.credinform.ru');
        $app['config']->set('globas.auth.user', 'test-user');
        $app['config']->set('globas.auth.password', 'test-password');
        $app['config']->set('globas.cache.store', 'array');
        // Обычный remember: flexible с defer() в тестах ведёт себя недетерминированно.
        $app['config']->set('globas.cache.swr', false);
        $app['config']->set('globas.http.retry', [1, 0]);
        $app['config']->set('globas.http.throttle.enabled', false);
    }
}
