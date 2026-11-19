<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

/**
 * Секция данных — единица кэша и единица показа.
 */
enum SectionKey: string
{
    case BasicInformation = 'basic_information';
    case Addresses = 'addresses';
    case Activities = 'activities';
    case Management = 'management';
    case ManagementArchive = 'management_archive';
    case Founders = 'founders';
    case Employees = 'employees';
    case CapitalHistory = 'capital_history';
    case BalanceSheets = 'balance';
    case Arbitrage = 'arbitrage';
    case RecommendedLists = 'recommended_lists';
    case Leasing = 'leasing';
    case LeasingFullText = 'leasing_fulltext';
    case SuspendedAccounts = 'suspended_accounts';
    case CriteriaReport = 'criteria_report';
    case Subscription = 'subscription';
    case TariffPeriod = 'tariff_period';
    case Orders = 'orders';
    case EnforcementProceedings = 'enforcement_proceedings';
    case Sro = 'sro';
    case Licenses = 'licenses';
    case TaxRegime = 'tax_regime';
    case Bankruptcy = 'bankruptcy';
    case BankruptcyKommersant = 'bankruptcy_kommersant';
    case AffiliatedCompanies = 'affiliated_companies';

    /**
     * Ключ TTL в `config('globas.cache.ttl')`.
     */
    public function ttlKey(): string
    {
        return match ($this) {
            self::BalanceSheets => 'balance',
            self::CriteriaReport => 'criteria_report',
            self::LeasingFullText => 'lease_fulltext',
            self::TariffPeriod => 'tariff_period',
            self::Orders => 'orders',
            default => 'section',
        };
    }

    /**
     * Секции, которые нужны только по действию пользователя: в прогрев и в
     * доску по умолчанию не попадают.
     *
     * Подписка, тарифный период и заказы — состояние учётной записи
     * (служебная страница), а не данные компании.
     */
    public function isDiagnostic(): bool
    {
        return in_array($this, [
            self::Subscription,
            self::TariffPeriod,
            self::Orders,
            self::SuspendedAccounts,
        ], true);
    }
}
