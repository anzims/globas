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

    /**
     * Ключ TTL в `config('globas.cache.ttl')`.
     */
    public function ttlKey(): string
    {
        return match ($this) {
            self::BalanceSheets => 'balance',
            self::CriteriaReport => 'criteria_report',
            self::LeasingFullText => 'lease_fulltext',
            default => 'section',
        };
    }

    /**
     * Секции, которые нужны только по действию пользователя: в прогрев и в
     * доску по умолчанию не попадают.
     */
    public function isDiagnostic(): bool
    {
        return in_array($this, [self::Subscription, self::SuspendedAccounts], true);
    }
}
