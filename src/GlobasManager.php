<?php

declare(strict_types=1);

namespace Anzims\Globas;

use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\Activities;
use Anzims\Globas\Data\Addresses;
use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CapitalHistory;
use Anzims\Globas\Data\CompanyLookupResult;
use Anzims\Globas\Data\Employees;
use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\SectionRequest;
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
