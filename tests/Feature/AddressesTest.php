<?php

declare(strict_types=1);

use Anzims\Globas\Data\Addresses;
use Anzims\Globas\Data\AddressItem;
use Anzims\Globas\GlobasManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;

/*
 * Фикстура tests/Fixtures/addresses.json — синтетические данные; форма и
 * названия полей сверены с живым ответом AddressesByCredinform. Реальных
 * ИНН и адресов в отслеживаемых файлах нет.
 */

/**
 * @return array<string, mixed>
 */
function addressesFixture(): array
{
    $path = __DIR__.'/../Fixtures/addresses.json';
    $data = json_decode((string) file_get_contents($path), true);

    if (! is_array($data)) {
        throw new RuntimeException('Не читается фикстура адресов: '.$path);
    }

    return $data;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function addressRow(array $overrides = []): array
{
    return array_merge([
        'addressType' => 'Юридический адрес',
        'postCode' => '454000',
        'region' => ['code' => '74', 'name' => 'Челябинская область'],
        'city' => 'г. Челябинск',
        'street' => 'ул. Примерная, д. 1',
    ], $overrides);
}

/**
 * Ссылки из HTML: href и содержимое тега.
 *
 * @return list<array{href: string, inner: string}>
 */
function mapLinks(string $html): array
{
    preg_match_all('/<a\b[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/s', $html, $matches, PREG_SET_ORDER);

    return array_map(
        static fn (array $match): array => ['href' => html_entity_decode($match[1]), 'inner' => $match[2]],
        $matches,
    );
}

it('мапит адреса из фикстуры: тип, части строки и дата', function () {
    $section = Addresses::fromArray(addressesFixture());

    expect($section->items)->toHaveCount(2)
        ->and($section->items[0]->addressType)->toBe('Юридический адрес')
        ->and($section->items[0]->line())
        ->toBe('454000, Челябинская область, г. Челябинск, ул. Примерная, д. 1')
        ->and($section->items[0]->updateLine())->toBeNull()
        ->and($section->items[1]->addressType)->toBe('Фактический адрес')
        ->and($section->items[1]->line())
        ->toBe('455000, Челябинская область, г. Магнитогорск, пр-т Примерный, д. 2')
        ->and($section->items[1]->updateLine())->toBe('открытые источники 29.12.2021');
});

it('мапит недостоверный адрес из ответа endpoint', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*AddressesByCredinform*' => dataResponse(addressesFixture()),
    ]);

    $item = app(GlobasManager::class)->addresses('7100000000')?->items[1];

    expect($item?->falseAddressGrn)->toBe('1234567890123')
        ->and($item?->falseAddressDate?->format('Y-m-d'))->toBe('2023-02-15')
        ->and($item?->isFalse())->toBeTrue();
});

it('опускает пустые части адреса', function () {
    $item = AddressItem::fromArray(addressRow([
        'postCode' => null,
        'city' => 'г. Магнитогорск',
        'street' => null,
    ]));

    expect($item->line())->toBe('Челябинская область, г. Магнитогорск');
});

it('строит строку недостоверности с ГРН и датой и красный стиль', function () {
    $item = Addresses::fromArray(addressesFixture())->items[1];

    expect($item->isFalse())->toBeTrue()
        ->and($item->falseLine())->toBe(
            'Сведения об адресе в ЕГРЮЛ признаны недостоверными адрес не соответствует действительности (ГРН 1234567890123 от 15.02.2023)',
        )
        ->and($item->style())->toBe('text-red-800 bg-red-100');
});

it('без признака недостоверности стиль пуст', function () {
    $item = AddressItem::fromArray(addressRow());

    expect($item->isFalse())->toBeFalse()
        ->and($item->falseLine())->toBeNull()
        ->and($item->style())->toBe('');
});

it('компактный вид выводит тип, адрес, дату и красный блок', function () {
    $section = Addresses::fromArray(addressesFixture());

    $html = Blade::render('<x-globas::addresses :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('Юридический адрес')
        ->and($html)->toContain('454000, Челябинская область, г. Челябинск, ул. Примерная, д. 1')
        ->and($html)->toContain('Фактический адрес')
        ->and($html)->toContain('text-xs text-gray-400')
        ->and($html)->toContain('открытые источники 29.12.2021')
        ->and($html)->toContain('пр-т Примерный, д. 2 <span class="text-xs text-gray-400">открытые источники 29.12.2021</span>')
        ->and($html)->toContain('<div>455000, Челябинская область, г. Магнитогорск, пр-т Примерный, д. 2 <span class="text-xs text-gray-400">')
        ->and($html)->toContain('Сведения об адресе в ЕГРЮЛ признаны недостоверными')
        ->and($html)->toContain('ГРН 1234567890123 от 15.02.2023')
        ->and($html)->toContain('text-red-800 bg-red-100')
        ->and($html)->not->toContain('; ');
});

it('карточный вид не теряет признаки', function () {
    $section = Addresses::fromArray(addressesFixture());

    $html = Blade::render('<x-globas::addresses :section="$section" variant="cards" />', ['section' => $section]);

    expect($html)->toContain('Юридический адрес')
        ->and($html)->toContain('Фактический адрес')
        ->and($html)->toContain('bg-red-100')
        ->and($html)->toContain('открытые источники 29.12.2021')
        ->and($html)->toContain('пр-т Примерный, д. 2 <span class="text-xs text-gray-400">открытые источники 29.12.2021</span>')
        ->and($html)->toContain('Сведения об адресе в ЕГРЮЛ признаны недостоверными адрес не соответствует действительности (ГРН 1234567890123 от 15.02.2023)')
        ->and($html)->toContain('ГРН 1234567890123')
        ->and($html)->toContain('15.02.2023')
        ->and($html)->toContain('<p class="text-gray-800">454000, Челябинская область, г. Челябинск, ул. Примерная, д. 1');
});

it('строит ссылку на Яндекс.Карты по текстовому адресу', function () {
    $item = AddressItem::fromArray(addressRow());

    expect($item->mapUrl())
        ->toBe('https://yandex.ru/maps/?text='.rawurlencode('454000, Челябинская область, г. Челябинск, ул. Примерная, д. 1'));
});

it('без адреса ссылка не строится', function () {
    expect(AddressItem::fromArray([])->mapUrl())->toBeNull();
});

it('иконка после адреса ведёт на Яндекс.Карты в обоих видах', function (string $variant) {
    $section = Addresses::fromArray(addressesFixture());

    $html = Blade::render('<x-globas::addresses :section="$section" variant="'.$variant.'" />', ['section' => $section]);

    $links = mapLinks($html);

    expect($links)->toHaveCount(2)
        ->and(array_column($links, 'href'))->toBe([
            'https://yandex.ru/maps/?text='.rawurlencode('454000, Челябинская область, г. Челябинск, ул. Примерная, д. 1'),
            'https://yandex.ru/maps/?text='.rawurlencode('455000, Челябинская область, г. Магнитогорск, пр-т Примерный, д. 2'),
        ]);

    foreach ($links as $link) {
        // Ссылка — только иконка; сам текст адреса в неё не входит.
        expect(trim(strip_tags($link['inner'])))->toBe('')
            ->and($link['inner'])->toContain('<svg')
            ->and($link['inner'])->toContain('aria-hidden="true"');
    }

    expect($html)->toContain('target="_blank"')
        ->and($html)->toContain('rel="noopener noreferrer"')
        ->and($html)->toContain('aria-label="Открыть на Яндекс.Картах"');
})->with(['compact', 'cards']);

it('без адреса иконка-ссылка не выводится', function () {
    $section = new Addresses([AddressItem::fromArray([])]);

    $html = Blade::render('<x-globas::addresses :section="$section" variant="compact" />', ['section' => $section]);

    expect(mapLinks($html))->toBe([]);
});

it('пустой ответ в компактном виде даёт «нет данных»', function () {
    $html = Blade::render('<x-globas::addresses :section="$section" variant="compact" />', [
        'section' => new Addresses,
    ]);

    expect($html)->toContain('нет данных');
});

it('пустой ответ в карточном виде даёт «Нет данных»', function () {
    $html = Blade::render('<x-globas::addresses :section="$section" variant="cards" />', [
        'section' => new Addresses,
    ]);

    expect($html)->toContain('Нет данных');
});
