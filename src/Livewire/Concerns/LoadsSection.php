<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire\Concerns;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\CompanyIdentity;
use Anzims\Globas\Data\CompanyLookupStatus;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Sections\CompanyResolver;
use Livewire\Attributes\Locked;

/**
 * Cache-first загрузка секции.
 *
 * mount() только смотрит в кэш (`peek`, без callback и HTTP): если данные уже
 * есть, блок попадает в первый же HTML. Промах → скелетон и `wire:init="load"`,
 * где секция догружается своим запросом. В публичном состоянии — только
 * скаляры; DTO живёт в #[Computed] и в snapshot не попадает.
 */
trait LoadsSection
{
    #[Locked]
    public string $inn = '';

    #[Locked]
    public ?string $numberType = null;

    public string $state = 'idle';

    public ?string $error = null;

    abstract protected function sectionKey(): SectionKey;

    abstract protected function endpoint(): Endpoint;

    protected function bootSection(string $inn, ?string $numberType = null): void
    {
        $this->inn = $inn;
        $this->numberType = $numberType;

        $identity = $this->cachedIdentity();

        if ($identity === null) {
            return;
        }

        $result = app(SectionCache::class)->peek($this->sectionRequest($identity->companyId));

        if (! $result->found) {
            return;
        }

        $this->state = $result->value === [] ? 'empty' : 'ready';
    }

    /**
     * Догрузка секции: один запрос на блок (или ноль, если успел прогреться).
     */
    public function load(): void
    {
        try {
            $lookup = app(CompanyResolver::class)->resolve($this->inn, $this->registrationType());

            if (! $lookup->isFound() || $lookup->company === null) {
                $this->state = $lookup->status === CompanyLookupStatus::Failed ? 'error' : 'empty';
                $this->error = $lookup->reason;

                return;
            }

            $data = app(GlobasClient::class)->section($this->sectionRequest($lookup->company->companyId));

            $this->state = $data === [] ? 'empty' : 'ready';
            $this->error = null;
        } catch (GlobasException $e) {
            $this->state = 'error';
            $this->error = $e->getMessage();
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function cachedPayload(): ?array
    {
        $identity = $this->cachedIdentity();

        if ($identity === null) {
            return null;
        }

        $result = app(SectionCache::class)->peek($this->sectionRequest($identity->companyId));

        return $result->found ? $result->value : null;
    }

    protected function registrationType(): RegistrationNumberType
    {
        return RegistrationNumberType::tryFrom((string) $this->numberType) ?? RegistrationNumberType::Tax;
    }

    protected function sectionRequest(string $companyId): SectionRequest
    {
        return new SectionRequest(
            section: $this->sectionKey(),
            endpoint: $this->endpoint(),
            companyId: $companyId,
        );
    }

    private function cachedIdentity(): ?CompanyIdentity
    {
        return app(CompanyResolver::class)->peek($this->inn, $this->registrationType());
    }
}
