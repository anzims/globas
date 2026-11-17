<?php

declare(strict_types=1);

use Anzims\Globas\Cache\CacheKeyFactory;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Country;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Enums\SectionKey;

it('различает один и тот же номер в ролях tax и reg', function () {
    $keys = new CacheKeyFactory;

    expect($keys->company(Country::Russia, RegistrationNumberType::Tax, '7100000000'))
        ->not->toBe($keys->company(Country::Russia, RegistrationNumberType::Reg, '7100000000'));
});

it('различает страны и языки', function () {
    $keys = new CacheKeyFactory;

    expect($keys->company(Country::Russia, RegistrationNumberType::Tax, '7100000000'))
        ->not->toBe($keys->company(Country::Kazakhstan, RegistrationNumberType::Tax, '7100000000'))
        ->and($keys->company(Country::Russia, RegistrationNumberType::Tax, '7100000000', 'Russian'))
        ->not->toBe($keys->company(Country::Russia, RegistrationNumberType::Tax, '7100000000', 'English'));
});

it('кладёт дискриминатор в ключ секции', function () {
    $keys = new CacheKeyFactory;

    $plain = new SectionRequest(SectionKey::BalanceSheets, Endpoint::BalanceSheets, 'company-guid');
    $yesterday = new SectionRequest(SectionKey::BalanceSheets, Endpoint::BalanceSheets, 'company-guid', discriminator: 'to:2026-01-01');

    expect($keys->section($plain))->toStartWith('globas:v1:section:balance:company-guid:default:Russian')
        ->and($keys->section($yesterday))->toContain('to:2026-01-01')
        ->and($keys->section($plain))->not->toBe($keys->section($yesterday));
});

it('различает секции одной компании', function () {
    $keys = new CacheKeyFactory;

    expect($keys->section(new SectionRequest(SectionKey::Activities, Endpoint::Activities, 'company-guid')))
        ->not->toBe($keys->section(new SectionRequest(SectionKey::Management, Endpoint::ManagementByUnifiedStateRegister, 'company-guid')));
});
