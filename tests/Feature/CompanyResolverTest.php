<?php

declare(strict_types=1);

use Anzims\Globas\Data\CompanyLookupStatus;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Sections\CompanyResolver;
use Illuminate\Support\Facades\Http;

it('находит компанию и кэширует результат', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
    ]);

    $resolver = app(CompanyResolver::class);

    $first = $resolver->resolve('7100000000');
    $second = $resolver->resolve('7100000000');

    expect($first->isFound())->toBeTrue()
        ->and($first->company?->companyId)->toBe('company-guid')
        ->and($second->company?->taxNumber)->toBe('7100000000')
        ->and(sentTimes('SearchCompany'))->toBe(1);
});

it('пустой список — notFound, а не исключение, и кэшируется коротко', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => []]),
    ]);

    $resolver = app(CompanyResolver::class);

    expect($resolver->resolve('7100000000')->status)->toBe(CompanyLookupStatus::NotFound)
        ->and($resolver->resolve('7100000000')->status)->toBe(CompanyLookupStatus::NotFound)
        ->and(sentTimes('SearchCompany'))->toBe(1);
});

it('один номер в ролях tax и reg — разные записи кэша', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
    ]);

    $resolver = app(CompanyResolver::class);
    $resolver->resolve('7100000000', RegistrationNumberType::Tax);
    $resolver->resolve('7100000000', RegistrationNumberType::Reg);

    $bodies = array_values(collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), 'SearchCompany'))
        ->map(fn (array $pair): array => (array) $pair[0]->data()['SearchCompanyParameters'])
        ->all());

    expect(sentTimes('SearchCompany'))->toBe(2)
        ->and($bodies[0]['taxNumber'])->toBe('7100000000')
        ->and($bodies[0]['registrationNumber'])->toBeNull()
        ->and($bodies[1]['taxNumber'])->toBeNull()
        ->and($bodies[1]['registrationNumber'])->toBe('7100000000');
});

it('сетевой сбой не кэшируется', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::sequence()
            ->pushStatus(500)
            ->push(['companyDataList' => [companyRow()]]),
    ]);

    $resolver = app(CompanyResolver::class);

    expect($resolver->resolve('7100000000')->status)->toBe(CompanyLookupStatus::Failed)
        ->and($resolver->resolve('7100000000')->isFound())->toBeTrue()
        ->and(sentTimes('SearchCompany'))->toBe(2);
});
