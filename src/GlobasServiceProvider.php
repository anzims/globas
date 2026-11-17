<?php

declare(strict_types=1);

namespace Anzims\Globas;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Точка входа пакета.
 *
 * Регистрирует:
 *  - конфиг `globas` (публикуется тегом globas-config);
 *  - вьюхи под неймспейсом из `globas.views.prefix` (по умолчанию `globas`);
 *  - анонимные Blade-компоненты `<x-globas::…>`;
 *  - переводы под неймспейсом `globas`;
 *  - Livewire-блоки — поимённо, без угадывания неймспейсов.
 */
final class GlobasServiceProvider extends ServiceProvider
{
    /**
     * Livewire-блоки пакета: имя компонента => класс.
     *
     * Список пополняется по мере появления блоков (Ф3). Регистрация
     * поимённая, чтобы имя компонента не зависело от структуры каталогов.
     *
     * @var array<string, class-string>
     */
    private const LIVEWIRE_COMPONENTS = [];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/globas.php', 'globas');
    }

    public function boot(): void
    {
        $prefix = (string) config('globas.views.prefix', 'globas');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'globas');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'globas');

        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', $prefix);

        $this->registerLivewireComponents();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/globas.php' => config_path('globas.php'),
            ], 'globas-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/globas'),
            ], 'globas-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/globas'),
            ], 'globas-lang');
        }
    }

    private function registerLivewireComponents(): void
    {
        foreach (self::LIVEWIRE_COMPONENTS as $name => $class) {
            Livewire::component($name, $class);
        }
    }
}
