<?php

declare(strict_types=1);

namespace Anzims\Globas;

use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\Activities;
use Anzims\Globas\Data\Addresses;
use Anzims\Globas\Data\Arbitrage;
use Anzims\Globas\Data\BalanceSheets;
use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CapitalHistory;
use Anzims\Globas\Data\CompanyLookupResult;
use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Data\Employees;
use Anzims\Globas\Data\Founders;
use Anzims\Globas\Data\Leasing;
use Anzims\Globas\Data\LeasingFullText;
use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\RecommendedLists;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Data\SubscriptionInfo;
use Anzims\Globas\Data\SuspendedAccounts;
use Anzims\Globas\Enums\Country;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Sections\CompanyResolver;

/**
 * Фасад данных: ИНН → DTO секции. Каждый метод самостоятелен — «только ССЧ»
 * или «только руководитель» решаются одним вызовом, без доски.
 */
final class GlobasManager
{
    public function __construct(
        private readonly GlobasClient $client,
        private readonly CompanyResolver $resolver,
    ) {}

    public function company(
        string $number,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
        Country $country = Country::Russia,
    ): CompanyLookupResult {
        return $this->resolver->resolve($number, $type, $country);
    }

    public function basicInformation(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?BasicInformation
    {
        $data = $this->section(SectionKey::BasicInformation, Endpoint::BasicInformation, $number, $type);

        return $data === null ? null : BasicInformation::fromArray($data);
    }

    public function addresses(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Addresses
    {
        $data = $this->section(SectionKey::Addresses, Endpoint::AddressesByCredinform, $number, $type);

        return $data === null ? null : Addresses::fromArray($data);
    }

    public function activities(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Activities
    {
        $data = $this->section(SectionKey::Activities, Endpoint::Activities, $number, $type);

        return $data === null ? null : Activities::fromArray($data);
    }

    public function management(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Management
    {
        $data = $this->section(SectionKey::Management, Endpoint::ManagementByUnifiedStateRegister, $number, $type);

        return $data === null ? null : Management::fromArray($data);
    }

    public function employees(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Employees
    {
        $data = $this->section(SectionKey::Employees, Endpoint::NumberOfEmployees, $number, $type);

        return $data === null ? null : Employees::fromArray($data);
    }

    public function capitalHistory(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?CapitalHistory
    {
        $data = $this->section(SectionKey::CapitalHistory, Endpoint::ShareCapitalHistory, $number, $type);

        return $data === null ? null : CapitalHistory::fromArray($data);
    }

    public function founders(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Founders
    {
        $data = $this->section(SectionKey::Founders, Endpoint::ShareholdersByCredinform, $number, $type);

        return $data === null ? null : Founders::fromArray($data);
    }

    public function balanceSheets(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?BalanceSheets
    {
        $data = $this->section(SectionKey::BalanceSheets, Endpoint::BalanceSheets, $number, $type);

        return $data === null ? null : BalanceSheets::fromArray($data);
    }

    public function arbitrage(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Arbitrage
    {
        $data = $this->section(SectionKey::Arbitrage, Endpoint::ArbitrageStatistics, $number, $type);

        return $data === null ? null : Arbitrage::fromArray($data);
    }

    public function recommendedLists(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?RecommendedLists
    {
        $data = $this->section(SectionKey::RecommendedLists, Endpoint::RecommendedLists, $number, $type);

        return $data === null ? null : RecommendedLists::fromArray($data);
    }

    public function leasing(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Leasing
    {
        $data = $this->section(SectionKey::Leasing, Endpoint::NotificationsLease, $number, $type);

        return $data === null ? null : Leasing::fromArray($data);
    }

    /**
     * Полный текст сообщения о лизинге: отдельный кэш по notificationIdentifier.
     */
    public function leasingFullText(
        string $number,
        string $identifier,
        ?string $sourceId = null,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
    ): ?LeasingFullText {
        $lookup = $this->resolver->resolve($number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return null;
        }

        $data = $this->client->section(new SectionRequest(
            section: SectionKey::LeasingFullText,
            endpoint: Endpoint::NotificationsFullText,
            companyId: $lookup->company->companyId,
            body: array_filter([
                'notificationIdentifier' => $identifier,
                'notificationSourceId' => $sourceId,
            ], fn (mixed $value): bool => $value !== null),
            discriminator: 'notification:'.$identifier,
        ));

        return LeasingFullText::fromArray($data);
    }

    public function criteriaReport(
        string $number,
        ?string $templateId = null,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
    ): ?CriteriaReport {
        $templateId ??= (string) config('globas.defaults.criteria_template', '');

        $lookup = $this->resolver->resolve($number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return null;
        }

        $data = $this->client->section(new SectionRequest(
            section: SectionKey::CriteriaReport,
            endpoint: Endpoint::CriteriaReport,
            companyId: $lookup->company->companyId,
            body: ['templateId' => $templateId],
            discriminator: 'template:'.$templateId,
        ));

        return CriteriaReport::fromArray($data);
    }

    public function suspendedAccounts(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?SuspendedAccounts
    {
        $data = $this->section(SectionKey::SuspendedAccounts, Endpoint::DecisionsAboutSuspendedBankAccounts, $number, $type);

        return $data === null ? null : SuspendedAccounts::fromArray($data);
    }

    /**
     * Служебная секция подписки: без companyId, тратит objectsRemaining.
     */
    public function subscription(): SubscriptionInfo
    {
        $data = $this->client->section(new SectionRequest(
            section: SectionKey::Subscription,
            endpoint: Endpoint::SubscriptionInfo,
            companyId: '',
        ));

        return SubscriptionInfo::fromArray($data);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function section(
        SectionKey $section,
        Endpoint $endpoint,
        string $number,
        RegistrationNumberType $type,
    ): ?array {
        $lookup = $this->resolver->resolve($number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return null;
        }

        return $this->client->section(new SectionRequest(
            section: $section,
            endpoint: $endpoint,
            companyId: $lookup->company->companyId,
        ));
    }
}
