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
use Livewire\Attributes\Computed;

final class SubscriptionBlock extends SectionBlock
{
    protected function sectionKey(): SectionKey
    {
        return SectionKey::Subscription;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::SubscriptionInfo;
    }

    protected function blockKey(): string
    {
        return 'subscription';
    }

    protected function view(): string
    {
        return 'globas::livewire.subscription';
    }

    /**
     * Подписка живёт на уровне учётной записи, поэтому компании здесь нет
     * и стандартная загрузка секции не подходит.
     */
    public function load(): void
    {
        try {
            $info = app(GlobasManager::class)->subscription();

            $this->state = $info->objectsRemaining === null && $info->tariffName === null
                ? 'empty'
                : 'ready';
            $this->error = null;
        } catch (GlobasException $e) {
            $this->state = 'error';
            $this->error = $e->getMessage();
        }
    }

    #[Computed]
    public function subscription(): ?SubscriptionInfo
    {
        $result = app(SectionCache::class)->peek(new SectionRequest(
            section: SectionKey::Subscription,
            endpoint: Endpoint::SubscriptionInfo,
            companyId: '',
        ));

        return $result->found ? SubscriptionInfo::fromArray($result->value) : null;
    }
}
