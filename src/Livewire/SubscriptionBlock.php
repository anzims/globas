<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Data\SubscriptionInfo;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\GlobasManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Подписка Глобаса — состояние учётной записи, а не данные компании.
 * Показывается только на служебной странице приложения.
 *
 * `GetInfo` расходует остаток объектов подписки, поэтому компонент не делает
 * запрос ни в mount(), ни в render(): только чтение кэша и явное «Обновить».
 */
final class SubscriptionBlock extends Component
{
    public ?string $error = null;

    public bool $refreshed = false;

    /**
     * Живой запрос: единственный путь получения и обновления данных.
     */
    public function refresh(): void
    {
        try {
            app(GlobasManager::class)->refreshSubscription();

            $this->error = null;
            $this->refreshed = true;
            unset($this->subscription);
        } catch (GlobasException $e) {
            $this->error = $e->getMessage();
        }
    }

    #[Computed]
    public function subscription(): ?SubscriptionInfo
    {
        $result = app(SectionCache::class)->peek($this->request());

        return $result->found ? SubscriptionInfo::fromArray($result->value) : null;
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.subscription';

        return view($view);
    }

    private function request(): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::Subscription,
            endpoint: Endpoint::SubscriptionInfo,
            companyId: '',
        );
    }
}
