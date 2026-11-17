<?php

declare(strict_types=1);

namespace Anzims\Globas\Jobs;

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Sections\CompanyResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

/**
 * Прогрев секций компании: только запрошенные (те, что реально показывает
 * страница), только отсутствующие в кэше. Один job на компанию.
 */
final class WarmCompanyDataJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    /**
     * @var array<string, array{0: SectionKey, 1: Endpoint}>
     */
    public const SECTIONS = [
        'basic_information' => [SectionKey::BasicInformation, Endpoint::BasicInformation],
        'addresses' => [SectionKey::Addresses, Endpoint::AddressesByCredinform],
        'activities' => [SectionKey::Activities, Endpoint::Activities],
        'management' => [SectionKey::Management, Endpoint::ManagementByUnifiedStateRegister],
        'founders' => [SectionKey::Founders, Endpoint::ShareholdersByCredinform],
        'employees' => [SectionKey::Employees, Endpoint::NumberOfEmployees],
        'capital_history' => [SectionKey::CapitalHistory, Endpoint::ShareCapitalHistory],
        'balance' => [SectionKey::BalanceSheets, Endpoint::BalanceSheets],
        'arbitrage' => [SectionKey::Arbitrage, Endpoint::ArbitrageStatistics],
        'recommended_lists' => [SectionKey::RecommendedLists, Endpoint::RecommendedLists],
        'lizing' => [SectionKey::Leasing, Endpoint::NotificationsLease],
        'criteria_report' => [SectionKey::CriteriaReport, Endpoint::CriteriaReport],
    ];

    /**
     * @param  list<string>  $sections
     */
    public function __construct(
        public string $number,
        public ?string $numberType = null,
        public array $sections = [],
    ) {}

    public function uniqueId(): string
    {
        return 'globas-warm:'.sha1($this->number);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->uniqueId()))->expireAfter(600)];
    }

    public function handle(CompanyResolver $resolver, GlobasClient $client, SectionCache $cache): void
    {
        $type = RegistrationNumberType::tryFrom((string) $this->numberType) ?? RegistrationNumberType::Tax;

        $lookup = $resolver->resolve($this->number, $type);

        if (! $lookup->isFound() || $lookup->company === null) {
            return;
        }

        $names = $this->sections === [] ? array_keys(self::SECTIONS) : $this->sections;

        foreach ($names as $name) {
            $definition = self::SECTIONS[$name] ?? null;

            if ($definition === null) {
                continue;
            }

            $request = new SectionRequest($definition[0], $definition[1], $lookup->company->companyId);

            if ($cache->peek($request)->found) {
                continue;
            }

            try {
                $client->section($request);
            } catch (GlobasException) {
                // Один сбойный раздел не должен срывать прогрев остальных.
                continue;
            }
        }
    }
}
