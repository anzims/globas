<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\BankruptcyNotifications;
use Anzims\Globas\Data\CompanyLookupStatus;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Sections\CompanyResolver;
use Livewire\Attributes\Computed;

/**
 * Банкротство компании: основной канал (`NotificationsBankruptcy`,
 * ЕФРСБ/Федресурс) и второй канал «Коммерсантъ» в одном блоке.
 *
 * Основной запрос всегда ограничен стороной «Должник»: без этого API
 * возвращает сообщения, где компания — кредитор, покупатель или участник
 * торгов. «Коммерсантъ» — событийная лента (`notificationTypes: null` —
 * все типы); он грузится отдельно по действию пользователя и живёт в своём
 * кэше под своей секцией.
 */
final class BankruptcyBlock extends SectionBlock
{
    /**
     * Максимум, который принимает API.
     */
    private const LIMIT = 500;

    public string $kommersantState = 'idle';

    public ?string $kommersantError = null;

    public function mount(string $inn, ?string $numberType = null, string $variant = 'cards'): void
    {
        parent::mount($inn, $numberType, $variant);

        if ($this->state === 'disabled') {
            return;
        }

        $identity = app(CompanyResolver::class)->peek($this->inn, $this->registrationType());

        if ($identity === null) {
            return;
        }

        $result = app(SectionCache::class)->peek($this->kommersantRequest($identity->companyId));

        if ($result->found) {
            $this->kommersantState = $result->value === [] ? 'empty' : 'ready';
        }
    }

    protected function sectionKey(): SectionKey
    {
        return SectionKey::Bankruptcy;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::NotificationsBankruptcy;
    }

    protected function blockKey(): string
    {
        return 'bankruptcy';
    }

    protected function view(): string
    {
        return 'globas::livewire.bankruptcy';
    }

    #[Computed]
    public function bankruptcy(): ?BankruptcyNotifications
    {
        $data = $this->payload();

        if ($data === null) {
            return $this->state === 'empty' && $this->error === null
                ? new BankruptcyNotifications
                : null;
        }

        return BankruptcyNotifications::fromArray($data);
    }

    /**
     * Второй канал читается из кэша при каждом рендере — без HTTP.
     */
    #[Computed]
    public function kommersant(): ?BankruptcyNotifications
    {
        $payload = $this->kommersantPayload();

        if ($payload !== null) {
            return BankruptcyNotifications::fromArray($payload);
        }

        return $this->kommersantState === 'empty' && $this->kommersantError === null
            ? new BankruptcyNotifications
            : null;
    }

    /**
     * Догрузка «Коммерсанта» по действию пользователя; повторный вызов
     * попадает в кэш и HTTP не делает.
     */
    public function loadKommersant(): void
    {
        try {
            $lookup = app(CompanyResolver::class)->resolve($this->inn, $this->registrationType());

            if (! $lookup->isFound() || $lookup->company === null) {
                $this->kommersantState = $lookup->status === CompanyLookupStatus::Failed ? 'error' : 'empty';
                $this->kommersantError = $lookup->reason;

                return;
            }

            $data = app(GlobasClient::class)->section($this->kommersantRequest($lookup->company->companyId));

            $this->kommersantState = $data === [] ? 'empty' : 'ready';
            $this->kommersantError = null;
        } catch (GlobasException $e) {
            $this->kommersantState = 'error';
            $this->kommersantError = $e->getMessage();
        }
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::Bankruptcy,
            endpoint: Endpoint::NotificationsBankruptcy,
            companyId: $companyId,
            body: [
                'sideGroups' => BankruptcyNotifications::DEBTOR_SIDE_GROUPS,
                'limit' => self::LIMIT,
            ],
        );
    }

    /**
     * Второй канал: схема принимает `notificationTypes`, null — все типы.
     * Неполный список молча отфильтровал бы часть событий, поэтому null.
     */
    protected function kommersantRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::BankruptcyKommersant,
            endpoint: Endpoint::NotificationsBankruptcyKommersant,
            companyId: $companyId,
            body: [
                'notificationTypes' => null,
                'limit' => self::LIMIT,
            ],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function kommersantPayload(): ?array
    {
        $identity = app(CompanyResolver::class)->peek($this->inn, $this->registrationType());

        if ($identity === null) {
            return null;
        }

        $result = app(SectionCache::class)->peek($this->kommersantRequest($identity->companyId));

        return $result->found ? $result->value : null;
    }
}
