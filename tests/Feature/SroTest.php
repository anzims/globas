<?php

declare(strict_types=1);

use Anzims\Globas\Contracts\LinkResolver;
use Anzims\Globas\Data\SroMembership;
use Anzims\Globas\Data\SroParticipations;
use Anzims\Globas\Livewire\SroBlock;
use Anzims\Globas\Support\ConfiguredLinkResolver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
 * Фикстура tests/Fixtures/sro.json — синтетические данные; форма и названия
 * полей сверены с живым ответом. Поддерживаются оба вида: прямой ответ
 * CompanyInformation/SRO (`data`) и секция внутри GetCompaniesSections.
 * Реальных ИНН и компаний в отслеживаемых файлах нет.
 */

/**
 * @return array<string, mixed>
 */
function sroFixture(): array
{
    $path = __DIR__.'/../Fixtures/sro.json';
    $data = json_decode((string) file_get_contents($path), true);

    if (! is_array($data)) {
        throw new RuntimeException('Не читается фикстура СРО: '.$path);
    }

    return $data;
}

/**
 * Ответ прямого эндпоинта: секция лежит в `data`.
 *
 * @return array<string, mixed>
 */
function sroDirectFixture(): array
{
    $nested = sroFixture();

    return [
        'data' => $nested['companiesData']['00000000-0000-0000-0000-000000000001']['sroInfo'],
        'commentRu' => 'Успешно',
    ];
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function sroPayload(array $rows): array
{
    return [
        'companiesData' => [
            '00000000-0000-0000-0000-000000000001' => [
                'sroInfo' => ['sroMemberList' => $rows],
            ],
        ],
        'commentRu' => 'Успешно',
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function sroRow(array $overrides = []): array
{
    return array_merge([
        'source' => 'НОСТРОЙ',
        'numberInSRO' => '1',
        'registrationDate' => '2020-01-15T00:00:00',
        'status' => 'Включен',
        'sroHeadInfo' => [
            'numberInStateRegister' => 'СРО-0001',
            'sroHeadCompany' => [
                'companyId' => '00000000-0000-0000-0000-000000000002',
                'captionName' => 'Ассоциация «Альфа-Тест»',
                'shortName' => 'Альфа-Тест',
                'name' => 'Ассоциация «Альфа-Тест»',
                'taxNumber' => '7100000001',
            ],
        ],
    ], $overrides);
}

it('мапит членство из ответа GetCompaniesSections', function () {
    $section = SroParticipations::fromArray(sroFixture());

    expect($section->hasData)->toBeTrue()
        ->and($section->items)->toHaveCount(3)
        ->and($section->items[0])->toBeInstanceOf(SroMembership::class)
        ->and($section->items[0]->name)->toBe('Ассоциация «Альфа-Тест»')
        ->and($section->items[0]->taxNumber)->toBe('7100000001')
        ->and($section->items[0]->status)->toBe('Включен')
        ->and($section->items[0]->source)->toBe('НОСТРОЙ')
        ->and($section->items[0]->number)->toBe('12')
        ->and($section->items[0]->registeredAt?->toDateString())->toBe('2020-01-15');
});

it('ставит действующие СРО выше, внутригрупповой порядок — по названию', function () {
    $section = SroParticipations::fromArray(sroFixture());

    expect(array_map(fn (SroMembership $item): ?string => $item->name, $section->all()))->toBe([
        'Ассоциация «Альфа-Тест»',
        'СРО «Бета-Тест»',
        'СРО «Гамма-Тест»',
    ])->and($section->activeCount())->toBe(2)
        ->and($section->hasActive())->toBeTrue();
});

it('помечает недействующие записи серым, действующие — обычным цветом', function () {
    $section = SroParticipations::fromArray(sroFixture());
    $all = $section->all();

    expect($all[0]->style())->toBe('text-gray-700')
        ->and($all[2]->style())->toBe('text-gray-500')
        ->and($all[2]->isActive())->toBeFalse();
});

it('различает отсутствие секции и пустое членство', function () {
    $missing = SroParticipations::fromArray([]);
    $empty = SroParticipations::fromArray(sroPayload([]));

    expect($missing->hasData)->toBeFalse()
        ->and($missing->line())->toBe('нет данных')
        ->and($empty->hasData)->toBeTrue()
        ->and($empty->isEmpty())->toBeTrue()
        ->and($empty->line())->toBe('Участие в СРО не найдено')
        ->and(SroParticipations::fromArray(sroFixture())->line())->toBeNull();
});

it('компактный вид выводит СРО по строкам со статусом', function () {
    $section = SroParticipations::fromArray(sroFixture());

    $html = Blade::render('<x-globas::sro :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('СРО')
        ->and($html)->toContain('«Ассоциация «Альфа-Тест»»')
        ->and($html)->toContain('7100000001')
        ->and($html)->toContain('Включен')
        ->and($html)->toContain('Исключен')
        ->and($html)->toContain('text-gray-500')
        ->and($html)->toContain('text-gray-700');
});

it('карточный вид выводит записи и пустое состояние', function () {
    $html = Blade::render('<x-globas::sro :section="$section" variant="cards" />', [
        'section' => SroParticipations::fromArray(sroFixture()),
    ]);

    expect($html)->toContain('СРО «Бета-Тест»')
        ->and($html)->toContain('7100000002');

    $empty = Blade::render('<x-globas::sro :section="$section" variant="cards" />', [
        'section' => SroParticipations::fromArray([]),
    ]);

    expect($empty)->toContain('нет данных');
});

it('ссылку на СРО строит LinkResolver, без него — текст', function () {
    $section = SroParticipations::fromArray(sroFixture());

    app()->instance(
        LinkResolver::class,
        new ConfiguredLinkResolver('https://example.test/counterparty?inn={inn}'),
    );

    $html = Blade::render('<x-globas::sro :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('href="https://example.test/counterparty?inn=7100000001"');
});

it('блок догружает секцию прямым эндпоинтом', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/SRO*' => Http::response(sroDirectFixture()),
    ]);

    Livewire::test(SroBlock::class, ['inn' => '7100000000'])
        ->assertSee('wire:init="load"', false)
        ->assertDontSee('Ассоциация «Альфа-Тест»')
        ->call('load')
        ->assertSee('Ассоциация «Альфа-Тест»');

    expect(sentTimes('CompanyInformation/SRO'))->toBe(1)
        ->and(sentTimes('GetCompaniesSections'))->toBe(0);

    $body = collect(Http::recorded())
        ->map(fn (array $pair): array => $pair[0]->data())
        ->firstWhere(fn (array $data): bool => ($data['companyId'] ?? null) === 'company-guid');

    expect($body)->not->toHaveKey('sectionKeyList');
});

it('блок без секции показывает нет данных', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/SRO*' => Http::response([
            'data' => null,
            'commentRu' => 'Успешно',
        ]),
    ]);

    Livewire::test(SroBlock::class, ['inn' => '7100000000', 'variant' => 'compact'])
        ->call('load')
        ->assertSee('нет данных');
});
