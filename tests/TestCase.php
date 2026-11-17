<?php

declare(strict_types=1);

namespace Anzims\Globas\Tests;

use Anzims\Globas\GlobasServiceProvider;
use Anzims\Satura\SaturaServiceProvider;
use Illuminate\Foundation\Application;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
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
        $app['config']->set('cache.default', 'array');
        $app['config']->set('globas.cache.store', 'array');
    }
}
