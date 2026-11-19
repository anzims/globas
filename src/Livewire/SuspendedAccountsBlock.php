<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Data\SuspendedAccounts;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Jobs\RefreshArrestsJob;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

final class SuspendedAccountsBlock extends SectionBlock
{
    /**
     * Оверрайд режима на инстансе: `manual` | `auto` | `never`.
     * Сильнее `config('globas.blocks.suspended_accounts.order_mode')`.
     */
    #[Locked]
    public ?string $orderMode = null;

    public bool $refreshQueued = false;

    public function mount(string $inn, ?string $numberType = null, ?string $orderMode = null, string $variant = 'cards'): void
    {
        $this->orderMode = $orderMode;

        parent::mount($inn, $numberType, $variant);

        if ($this->state !== 'disabled' && $this->resolvedOrderMode() === 'auto') {
            RefreshArrestsJob::dispatch($inn, $numberType);
        }
    }

    public function canRefresh(): bool
    {
        return $this->resolvedOrderMode() !== 'never';
    }

    /**
     * Кнопка «Обновить»: заказ уходит в очередь, веб-запрос ничего не ждёт.
     */
    public function refresh(): void
    {
        if (! $this->canRefresh()) {
            return;
        }

        RefreshArrestsJob::dispatch($this->inn, $this->numberType);
        $this->refreshQueued = true;
    }

    private function resolvedOrderMode(): string
    {
        return $this->orderMode ?? (string) config('globas.blocks.suspended_accounts.order_mode', 'manual');
    }

    protected function sectionKey(): SectionKey
    {
        return SectionKey::SuspendedAccounts;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::DecisionsAboutSuspendedBankAccounts;
    }

    protected function blockKey(): string
    {
        return 'suspended-accounts';
    }

    protected function view(): string
    {
        return 'globas::livewire.suspended-accounts';
    }

    #[Computed]
    public function suspendedAccounts(): ?SuspendedAccounts
    {
        $data = $this->payload();

        return $data === null ? null : SuspendedAccounts::fromArray($data);
    }
}
