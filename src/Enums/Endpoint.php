<?php

declare(strict_types=1);

namespace Anzims\Globas\Enums;

/**
 * Единственный источник путей API и формы ответа.
 */
enum Endpoint: string
{
    case AccessKey = 'api/Authorization/GetAccessKey';
    case SearchCompany = 'api/Search/SearchCompany';
    case GetCompaniesSections = 'api/CompanySection/GetCompaniesSections';

    case BasicInformation = 'api/CompanyInformation/BasicInformation';
    case Activities = 'api/CompanyInformation/Activities';
    case AddressesByCredinform = 'api/CompanyInformation/AddressesByCredinform';
    case ManagementByUnifiedStateRegister = 'api/CompanyInformation/ManagementByUnifiedStateRegister';
    case ManagementByCredinform = 'api/CompanyInformation/ManagementByCredinform';
    case ShareholdersByCredinform = 'api/CompanyInformation/ShareholdersByCredinform';
    case ShareholdersByUnifiedStateRegister = 'api/CompanyInformation/ShareholdersByUnifiedStateRegister';
    case NumberOfEmployees = 'api/CompanyInformation/NumberOfEmployees';
    case ShareCapitalHistory = 'api/CompanyInformation/ShareCapitalHistory';
    case BalanceSheets = 'api/CompanyInformation/BalanceSheets';
    case ArbitrageStatistics = 'api/CompanyInformation/ArbitrageStatistics';
    case RecommendedLists = 'api/CompanyInformation/RecommendedLists';
    case NotificationsLease = 'api/CompanyInformation/NotificationsLease';
    case NotificationsFullText = 'api/CompanyInformation/NotificationsFullText';
    case DecisionsAboutSuspendedBankAccounts = 'api/CompanyInformation/DecisionsAboutSuspendedBankAccounts';

    case CriteriaReport = 'api/Report/CriteriaReport/GetData';

    case OrderList = 'api/Order/GetList';
    case PutArrestsOfAccounts = 'api/Order/PutArrestsOfAccounts';

    case SubscriptionInfo = 'api/Subscription/GetInfo';
    case SubscriptionTariffPeriod = 'api/Subscription/GetCompaniesTariffPeriod';

    public function envelope(): Envelope
    {
        return match ($this) {
            self::AccessKey,
            self::SearchCompany,
            self::GetCompaniesSections,
            self::OrderList,
            self::PutArrestsOfAccounts,
            self::SubscriptionInfo,
            self::SubscriptionTariffPeriod => Envelope::Root,
            default => Envelope::Data,
        };
    }

    /**
     * Заказ справки не идемпотентен и стоит денег — повторов нет.
     */
    public function isRetryable(): bool
    {
        return $this !== self::PutArrestsOfAccounts;
    }

    /**
     * Токен нужен всем, кроме его собственной выдачи.
     */
    public function requiresToken(): bool
    {
        return $this !== self::AccessKey;
    }

    public function url(string $baseUrl, string $apiVersion = '1.9'): string
    {
        return rtrim($baseUrl, '/').'/'.$this->value.'?apiVersion='.rawurlencode($apiVersion);
    }
}
