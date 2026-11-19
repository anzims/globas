<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Data\Orders;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\OrderPeriod;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\GlobasManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Заказы Глобаса за период: справки и отчёты, которые тарифицируются
 * отдельно. Список бесплатный, поэтому грузится сам (сначала из кэша).
 */
final class OrdersBlock extends Component
{
    public string $period = 'day';

    public ?string $error = null;

    public bool $refreshed = false;

    #[Computed]
    public function orders(): ?Orders
    {
        $result = app(SectionCache::class)->peek($this->request());

        return $result->found ? Orders::fromArray($result->value) : null;
    }

    /**
     * Промах кэша: одна загрузка за период.
     */
    public function load(): void
    {
        if ($this->orders() === null) {
            $this->refresh();
        }
    }

    public function setPeriod(string $period): void
    {
        $next = OrderPeriod::tryFrom($period);

        if ($next === null || $next->value === $this->period) {
            return;
        }

        $this->period = $next->value;
        unset($this->orders);

        $this->refresh();
    }

    public function refresh(): void
    {
        try {
            app(GlobasManager::class)->refreshOrders($this->orderPeriod());

            $this->error = null;
            $this->refreshed = true;
            unset($this->orders);
        } catch (GlobasException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.orders';

        return view($view);
    }

    private function orderPeriod(): OrderPeriod
    {
        return OrderPeriod::tryFrom($this->period) ?? OrderPeriod::Day;
    }

    private function request(): SectionRequest
    {
        [$from, $to] = $this->orderPeriod()->range();

        return new SectionRequest(
            section: SectionKey::Orders,
            endpoint: Endpoint::OrderList,
            companyId: '',
            body: [
                'startDate' => $from->toIso8601String(),
                'endDate' => $to->toIso8601String(),
            ],
            discriminator: 'period:'.$this->orderPeriod()->value,
        );
    }
}
