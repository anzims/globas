<?php

declare(strict_types=1);

namespace Anzims\Globas;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\Activities;
use Anzims\Globas\Data\Addresses;
use Anzims\Globas\Data\AffiliatedCompanies;
use Anzims\Globas\Data\Arbitrage;
use Anzims\Globas\Data\ArrestsOrderResult;
use Anzims\Globas\Data\BalanceSheets;
use Anzims\Globas\Data\BankruptcyNotifications;
use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CapitalHistory;
use Anzims\Globas\Data\CompanyLookupResult;
use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Data\Employees;
use Anzims\Globas\Data\Founders;
use Anzims\Globas\Data\Leasing;
use Anzims\Globas\Data\LeasingFullText;
use Anzims\Globas\Data\Licenses;
use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementArchive;
use Anzims\Globas\Data\OrderInfo;
use Anzims\Globas\Data\Orders;
use Anzims\Globas\Data\RecommendedLists;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Data\SubscriptionInfo;
use Anzims\Globas\Data\SuspendedAccounts;
use Anzims\Globas\Data\TariffPeriod;
use Anzims\Globas\Data\TaxRegime;
use Anzims\Globas\Enums\Country;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\OrderPeriod;
use Anzims\Globas\Enums\OrderStatus;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Sections\CompanyResolver;
use Anzims\Globas\Support\CriteriaTemplate;

/**
 * Фасад данных: ИНН → DTO секции. Каждый метод самостоятелен — «только ССЧ»
 * или «только руководитель» решаются одним вызовом, без доски.
 */
final class GlobasManager
{
    public function __construct(
        private readonly GlobasClient $client,
        private readonly CompanyResolver $resolver,
        private readonly SectionCache $cache,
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

    /**
     * Архив руководителей по данным Credinform: отдельная секция и кэш.
     */
    public function managementArchive(
        string $number,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
    ): ?ManagementArchive {
        $data = $this->section(SectionKey::ManagementArchive, Endpoint::ManagementByCredinform, $number, $type);

        return $data === null ? null : ManagementArchive::fromArray($data);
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
        $templateId = trim((string) ($templateId ?? CriteriaTemplate::id()));

        if ($templateId === '') {
            throw new GlobasException(CriteriaTemplate::MISSING_MESSAGE);
        }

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
     * Лицензии: по умолчанию API отдаёт только действующие.
     */
    public function licenses(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?Licenses
    {
        $data = $this->section(SectionKey::Licenses, Endpoint::Licenses, $number, $type, ['limit' => 500]);

        return $data === null ? null : Licenses::fromArray($data);
    }

    /**
     * Налоговый режим по открытым данным ФНС.
     */
    public function taxRegime(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?TaxRegime
    {
        $data = $this->section(SectionKey::TaxRegime, Endpoint::FederalTaxServiceOpenData, $number, $type);

        return $data === null ? null : TaxRegime::fromArray($data);
    }

    /**
     * Сообщения о банкротстве, где компания — должник.
     */
    public function bankruptcy(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?BankruptcyNotifications
    {
        $data = $this->section(SectionKey::Bankruptcy, Endpoint::NotificationsBankruptcy, $number, $type, [
            'sideGroups' => BankruptcyNotifications::DEBTOR_SIDE_GROUPS,
            'limit' => 500,
        ]);

        return $data === null ? null : BankruptcyNotifications::fromArray($data);
    }

    /**
     * Второй канал банкротства — событийная лента «Коммерсанта».
     */
    public function bankruptcyKommersant(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?BankruptcyNotifications
    {
        $data = $this->section(SectionKey::BankruptcyKommersant, Endpoint::NotificationsBankruptcyKommersant, $number, $type, [
            'notificationTypes' => null,
            'limit' => 500,
        ]);

        return $data === null ? null : BankruptcyNotifications::fromArray($data);
    }

    /**
     * Аффилированные компании: тип связи передаётся явно, иначе ответ пуст.
     */
    public function affiliatedCompanies(string $number, RegistrationNumberType $type = RegistrationNumberType::Tax): ?AffiliatedCompanies
    {
        $data = $this->section(SectionKey::AffiliatedCompanies, Endpoint::AffiliatedCompanies, $number, $type, [
            'affiliationTypes' => AffiliatedCompanies::AFFILIATION_TYPES,
        ]);

        return $data === null ? null : AffiliatedCompanies::fromArray($data);
    }

    /**
     * Служебная секция подписки: читается из кэша, без companyId.
     *
     * `GetInfo` расходует остаток объектов подписки, поэтому живой запрос —
     * только `refreshSubscription()` по явному действию пользователя.
     */
    public function subscription(): SubscriptionInfo
    {
        return SubscriptionInfo::fromArray(
            $this->client->section($this->serviceRequest(SectionKey::Subscription, Endpoint::SubscriptionInfo)),
        );
    }

    /**
     * Живой запрос подписки мимо кэша, результат кладётся в кэш.
     */
    public function refreshSubscription(): SubscriptionInfo
    {
        $request = $this->serviceRequest(SectionKey::Subscription, Endpoint::SubscriptionInfo);

        $data = $this->client->raw($request->endpoint);

        $this->cache->put($request, $data);

        return SubscriptionInfo::fromArray($data);
    }

    /**
     * Компании, по которым уже запрашивались данные в текущем тарифном
     * периоде. Список меняется в течение дня, поэтому кэш короткий.
     */
    public function tariffPeriod(): TariffPeriod
    {
        return TariffPeriod::fromArray(
            $this->client->section($this->serviceRequest(SectionKey::TariffPeriod, Endpoint::SubscriptionTariffPeriod)),
        );
    }

    /**
     * Живой запрос тарифного периода мимо кэша, результат кладётся в кэш.
     */
    public function refreshTariffPeriod(): TariffPeriod
    {
        $request = $this->serviceRequest(SectionKey::TariffPeriod, Endpoint::SubscriptionTariffPeriod);

        $data = $this->client->raw($request->endpoint);

        $this->cache->put($request, $data);

        return TariffPeriod::fromArray($data);
    }

    /**
     * Заказ справки о приостановлении счетов. Не идемпотентен и стоит денег,
     * поэтому только примитив: политику решает блок или приложение.
     */
    public function createArrestsOrder(
        string $number,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
    ): ?ArrestsOrderResult {
        $lookup = $this->resolver->resolve($number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return null;
        }

        $data = $this->client->raw(
            Endpoint::PutArrestsOfAccounts,
            $this->body(['companyId' => $lookup->company->companyId]),
        );

        return ArrestsOrderResult::fromArray($data);
    }

    /**
     * Заказы за период: живой запрос мимо кэша. Так работает опрос статуса
     * после заказа, поэтому страница берёт список через `cachedOrders()`.
     *
     * @return list<OrderInfo>
     */
    public function orders(OrderPeriod $period = OrderPeriod::Day): array
    {
        $request = $this->ordersRequest($period);

        return Orders::fromArray($this->client->raw($request->endpoint, $request->body))->items;
    }

    /**
     * Список заказов из кэша (SWR): страница не ждёт сеть на каждый рендер.
     */
    public function cachedOrders(OrderPeriod $period = OrderPeriod::Day): Orders
    {
        return Orders::fromArray($this->client->section($this->ordersRequest($period)));
    }

    /**
     * Живой запрос заказов, результат кладётся в кэш.
     */
    public function refreshOrders(OrderPeriod $period = OrderPeriod::Day): Orders
    {
        $request = $this->ordersRequest($period);

        $data = $this->client->raw($request->endpoint, $request->body);

        $this->cache->put($request, $data);

        return Orders::fromArray($data);
    }

    public function orderStatus(string $orderGuid): OrderStatus
    {
        foreach ($this->orders() as $order) {
            if ($order->orderGuid === $orderGuid) {
                return $order->status;
            }
        }

        return OrderStatus::Unknown;
    }

    /**
     * Обновлённые решения о приостановлении счетов: мимо кэша, с записью в него.
     */
    public function refreshSuspendedAccounts(
        string $number,
        RegistrationNumberType $type = RegistrationNumberType::Tax,
    ): ?SuspendedAccounts {
        $lookup = $this->resolver->resolve($number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return null;
        }

        $request = new SectionRequest(
            section: SectionKey::SuspendedAccounts,
            endpoint: Endpoint::DecisionsAboutSuspendedBankAccounts,
            companyId: $lookup->company->companyId,
        );

        $data = $this->client->raw($request->endpoint, $this->body(['companyId' => $request->companyId]));

        $this->cache->put($request, $data);

        return SuspendedAccounts::fromArray($data);
    }

    /**
     * Служебная секция учётной записи: без компании и без дискриминатора.
     */
    private function serviceRequest(SectionKey $section, Endpoint $endpoint): SectionRequest
    {
        return new SectionRequest(
            section: $section,
            endpoint: $endpoint,
            companyId: '',
        );
    }

    /**
     * Запрос списка заказов: ключ кэша — период, а не даты в теле.
     */
    private function ordersRequest(OrderPeriod $period): SectionRequest
    {
        [$from, $to] = $period->range();

        return new SectionRequest(
            section: SectionKey::Orders,
            endpoint: Endpoint::OrderList,
            companyId: '',
            body: [
                'startDate' => $from->toIso8601String(),
                'endDate' => $to->toIso8601String(),
            ],
            discriminator: 'period:'.$period->value,
        );
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function body(array $extra = []): array
    {
        return array_merge([
            'language' => (string) config('globas.defaults.language', 'Russian'),
            'country' => (string) config('globas.defaults.country', 'Russia'),
        ], $extra);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>|null
     */
    private function section(
        SectionKey $section,
        Endpoint $endpoint,
        string $number,
        RegistrationNumberType $type,
        array $body = [],
    ): ?array {
        $lookup = $this->resolver->resolve($number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return null;
        }

        return $this->client->section(new SectionRequest(
            section: $section,
            endpoint: $endpoint,
            companyId: $lookup->company->companyId,
            body: $body,
        ));
    }
}
