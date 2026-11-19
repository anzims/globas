<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Contracts\AccessTokenProvider;
use Anzims\Globas\Data\TokenInfo;
use Anzims\Globas\Exceptions\GlobasException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Служебная страница Глобаса: состояние учётной записи — подписка, тарифный
 * период, заказы, токен. Данные контрагента живут на карточке компании,
 * здесь их нет.
 *
 * Настройки (адрес API, кэш, шаблон критериев) показываются только из
 * конфига: ни логин, ни пароль, ни значение токена на страницу не попадают.
 *
 * Layout приходит из `config('globas.service_page.layout')`: пакет не знает,
 * как устроено приложение. Ссылка на тестовую страницу показывается, только
 * если приложение зарегистрировало маршрут `globas.test`.
 */
#[Title('Глобас — служебная')]
final class ServicePage extends Component
{
    public ?string $tokenError = null;

    public bool $tokenRefreshed = false;

    /**
     * Принудительное обновление токена: старый забывается, новый берётся
     * у API сразу, чтобы на странице были настоящие сроки.
     */
    public function refreshToken(): void
    {
        try {
            $provider = app(AccessTokenProvider::class);
            $provider->forget();
            $provider->token();

            $this->tokenError = null;
            $this->tokenRefreshed = true;
            unset($this->token);
        } catch (GlobasException $e) {
            $this->tokenError = $e->getMessage();
        }
    }

    /**
     * Только чтение кэша: за открытие страницы к API не ходим.
     */
    #[Computed]
    public function token(): ?TokenInfo
    {
        return app(AccessTokenProvider::class)->status();
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.service-page';

        return view($view, [
            'configuration' => $this->configuration(),
            'testPageUrl' => Route::has('globas.test') ? route('globas.test') : null,
        ])->layout((string) config('globas.service_page.layout', 'layouts.app'), [
            'title' => 'Глобас — служебная',
        ]);
    }

    /**
     * @return array{base_url: string, api_version: string, store: string, prefix: string, enabled: list<string>, criteria_template: string, token_ttl: int}
     */
    private function configuration(): array
    {
        $enabled = [];

        foreach ((array) config('globas.blocks.enabled', []) as $key => $value) {
            if ($value === true) {
                $enabled[] = (string) $key;
            }
        }

        $store = config('globas.cache.store');

        return [
            'base_url' => (string) config('globas.base_url', ''),
            'api_version' => (string) config('globas.api_version', ''),
            'store' => is_string($store) && $store !== '' ? $store : 'по умолчанию',
            'prefix' => (string) config('globas.cache.prefix', ''),
            'enabled' => $enabled,
            'criteria_template' => (string) config('globas.defaults.criteria_template', ''),
            'token_ttl' => (int) config('globas.cache.token_ttl', 0),
        ];
    }
}
