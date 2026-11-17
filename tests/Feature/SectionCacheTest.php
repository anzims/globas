<?php

declare(strict_types=1);

use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Data\SectionRequest;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\SectionKey;
use Anzims\Globas\GlobasManager;
use Illuminate\Support\Facades\Http;

function sectionRequest(SectionKey $section = SectionKey::BasicInformation, Endpoint $endpoint = Endpoint::BasicInformation, string $discriminator = ''): SectionRequest
{
    return new SectionRequest($section, $endpoint, 'company-guid', discriminator: $discriminator);
}

it('второй вызов секции не идёт в сеть', function () {
    fakeSections('BasicInformation', ['shortName' => 'ООО «Ромашка»']);

    $manager = app(GlobasManager::class);

    expect($manager->basicInformation('7100000000')?->shortName)->toBe('ООО «Ромашка»')
        ->and($manager->basicInformation('7100000000')?->shortName)->toBe('ООО «Ромашка»')
        ->and(sentTimes('BasicInformation'))->toBe(1);
});

it('peek не делает HTTP даже на пустом кэше', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*BasicInformation*' => dataResponse(['shortName' => 'ООО «Ромашка»']),
    ]);

    $cache = app(SectionCache::class);

    expect($cache->peek(sectionRequest())->found)->toBeFalse()
        ->and(Http::recorded())->toBeEmpty();

    app(GlobasManager::class)->basicInformation('7100000000');

    expect($cache->peek(sectionRequest())->found)->toBeTrue()
        ->and($cache->peek(sectionRequest())->value)->toMatchArray(['shortName' => 'ООО «Ромашка»']);
});

it('пустой ответ помечается коротко и не дёргает API повторно', function () {
    fakeSections('BasicInformation', []);

    $manager = app(GlobasManager::class);

    expect($manager->basicInformation('7100000000'))->not->toBeNull()
        ->and($manager->basicInformation('7100000000'))->not->toBeNull()
        ->and(sentTimes('BasicInformation'))->toBe(1);
});

it('разные дискриминаторы — разные записи кэша', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*ShareCapitalHistory*' => dataResponse(['historyShareCapitalList' => []]),
    ]);

    $client = app(GlobasClient::class);
    $client->section(sectionRequest(SectionKey::CapitalHistory, Endpoint::ShareCapitalHistory, 'to:2026-01-01'));
    $client->section(sectionRequest(SectionKey::CapitalHistory, Endpoint::ShareCapitalHistory, 'to:2026-02-01'));

    expect(sentTimes('ShareCapitalHistory'))->toBe(2);
});
