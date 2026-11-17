<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\Leasing;
use Anzims\Globas\Data\LeasingFullText;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Sections\CompanyResolver;
use Livewire\Attributes\Computed;

/**
 * Лизинг: список — одной секцией, полный текст сообщения — только по действию
 * пользователя, с отдельным кэшем по notificationIdentifier.
 */
final class LeasingBlock extends SectionBlock
{
    public ?string $fullTextId = null;

    protected function sectionKey(): SectionKey
    {
        return SectionKey::Leasing;
    }

    protected function endpoint(): Endpoint
    {
        return Endpoint::NotificationsLease;
    }

    protected function blockKey(): string
    {
        return 'lizing';
    }

    protected function view(): string
    {
        return 'globas::livewire.lizing';
    }

    #[Computed]
    public function leasing(): ?Leasing
    {
        $data = $this->payload();

        return $data === null ? null : Leasing::fromArray($data);
    }

    public function showFullText(string $identifier, ?string $sourceId = null): void
    {
        $identity = app(CompanyResolver::class)->peek($this->inn, $this->registrationType());

        if ($identity === null) {
            return;
        }

        try {
            app(GlobasClient::class)->section($this->fullTextRequest($identity->companyId, $identifier, $sourceId));
            $this->fullTextId = $identifier;
            $this->error = null;
        } catch (GlobasException $e) {
            $this->fullTextId = null;
            $this->error = $e->getMessage();
        }
    }

    #[Computed]
    public function fullText(): ?LeasingFullText
    {
        if ($this->fullTextId === null) {
            return null;
        }

        $identity = app(CompanyResolver::class)->peek($this->inn, $this->registrationType());

        if ($identity === null) {
            return null;
        }

        $result = app(SectionCache::class)->peek($this->fullTextRequest($identity->companyId, $this->fullTextId, null));

        return $result->found ? LeasingFullText::fromArray($result->value) : null;
    }

    private function fullTextRequest(string $companyId, string $identifier, ?string $sourceId): SectionRequest
    {
        return new SectionRequest(
            section: SectionKey::LeasingFullText,
            endpoint: Endpoint::NotificationsFullText,
            companyId: $companyId,
            body: array_filter([
                'notificationIdentifier' => $identifier,
                'notificationSourceId' => $sourceId,
            ], fn (mixed $value): bool => $value !== null),
            discriminator: 'notification:'.$identifier,
        );
    }
}
