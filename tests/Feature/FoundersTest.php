<?php

declare(strict_types=1);

use Anzims\Globas\Data\FounderEntry;
use Anzims\Globas\Data\Founders;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;

it('мапит четыре списка учредителей: ФЛ, ЮЛ, нерезидентов и «прочих»', function () {
    $founders = Founders::fromArray([
        'naturalPersonList' => [[
            'lastNameRu' => 'ИВАНОВ',
            'firstNameRu' => 'ПЁТР',
            'patronymicRu' => 'СЕРГЕЕВИЧ',
            'share' => 60,
            'sharePercentDateFrom' => '2019-01-31T00:00:00',
            'taxNumber' => '000000000000',
            'nationality' => 'RU',
        ]],
        'companyList' => [[
            'name' => 'ОБЩЕСТВО С ОГРАНИЧЕННОЙ ОТВЕТСТВЕННОСТЬЮ «РОМАШКА»',
            'share' => 30,
            'sharePercentDateAsOf' => '2018-09-30T00:00:00',
            'taxNumber' => '0000000000',
            'country' => ['code' => 'RU'],
        ]],
        'legalEntityList' => [[
            'name' => 'ROMASHKA HOLDING LIMITED',
            'share' => 9.99,
            'country' => ['code' => 'CY'],
        ]],
        'otherList' => [[
            'share' => 0.01,
            'description' => 'Прочие',
        ]],
    ]);

    expect($founders->items)->toHaveCount(4)
        ->and($founders->items[0]->type)->toBe(FounderEntry::PERSON)
        ->and($founders->items[0]->name)->toBe('ИВАНОВ ПЁТР СЕРГЕЕВИЧ')
        ->and($founders->items[0]->taxNumber)->toBe('000000000000')
        ->and($founders->items[0]->shareSince?->format('Y-m-d'))->toBe('2019-01-31')
        ->and($founders->items[0]->isNonResident())->toBeFalse()
        ->and($founders->items[1]->type)->toBe(FounderEntry::COMPANY)
        // у ЮЛ дата доли приходит в sharePercentDateAsOf
        ->and($founders->items[1]->shareSince?->format('Y-m-d'))->toBe('2018-09-30')
        ->and($founders->items[1]->countryCode)->toBe('RU')
        ->and($founders->items[2]->type)->toBe(FounderEntry::COMPANY)
        ->and($founders->items[2]->isNonResident())->toBeTrue()
        ->and($founders->items[3]->type)->toBe(FounderEntry::OTHER)
        ->and($founders->items[3]->name)->toBe('Прочие')
        ->and($founders->items[3]->label())->toBe('Прочие');
});

it('не падает на «прочих» с описанием без ключевых слов и без описания', function () {
    $founders = Founders::fromArray(['otherList' => [
        ['share' => 0.01, 'description' => 'Прочие', 'isAccessDenied' => false],
        ['share' => 0, 'isAccessDenied' => false],
    ]]);

    expect($founders->items)->toHaveCount(2)
        ->and($founders->items[0]->type)->toBe(FounderEntry::OTHER)
        ->and($founders->items[0]->label())->toBe('Прочие')
        ->and($founders->items[1]->type)->toBe(FounderEntry::OTHER)
        ->and($founders->items[1]->name)->toBeNull();
});

it('«прочие» показывают количество группы', function () {
    $founders = Founders::fromArray(['otherList' => [
        ['description' => 'Юридические лица', 'count' => 2, 'share' => 100],
        ['description' => 'Физические лица', 'count' => 1, 'share' => 0],
    ]]);

    expect($founders->items[0]->label())->toBe('Юридические лица (2)')
        ->and($founders->items[0]->type)->toBe(FounderEntry::OTHER)
        ->and($founders->items[1]->label())->toBe('Физические лица');
});

it('делит учредителей на действующих и архивных', function () {
    $founders = Founders::fromArray([
        'naturalPersonList' => [
            [
                'lastNameRu' => 'АРХИВНЫЙ',
                'beginDate' => '2010-01-01T00:00:00',
                'endDate' => '2020-01-01T00:00:00',
                'share' => 100,
            ],
            [
                'lastNameRu' => 'ДЕЙСТВУЮЩИЙ',
                'sharePercentDateFrom' => '2020-06-01T00:00:00',
                'share' => 100,
            ],
        ],
    ]);

    expect($founders->current())->toHaveCount(1)
        ->and($founders->archive())->toHaveCount(1)
        ->and($founders->all()[0]->name)->toBe('ДЕЙСТВУЮЩИЙ')
        ->and($founders->archive()[0]->period())->toBe('с 01.01.2010 по 01.01.2020');
});

it('разворачивает архивную выгрузку ЕГРЮЛ', function () {
    $founders = Founders::fromArray([
        'shareholderUnifiedStateRegisterList' => [[
            'dateChange' => '2024-01-01T00:00:00',
            'foundersInRegisterList' => [
                ['nameRu' => 'ПЕТРОВ ПЁТР ПЕТРОВИЧ', 'sharePercent' => 50, 'beginDate' => '2010-01-01T00:00:00'],
                // share здесь — номинальная сумма, процентом не является
                ['nameRu' => 'ООО «РОМАШКА»', 'sharePercent' => 50, 'share' => 5000, 'beginDate' => '2015-01-01T00:00:00'],
            ],
        ]],
    ]);

    expect($founders->items)->toHaveCount(2)
        ->and($founders->items[0]->type)->toBe(FounderEntry::PERSON)
        ->and($founders->items[0]->name)->toBe('ПЕТРОВ ПЁТР ПЕТРОВИЧ')
        ->and($founders->items[0]->share)->toBe('50')
        ->and($founders->items[1]->type)->toBe(FounderEntry::COMPANY)
        ->and($founders->items[1]->name)->toBe('ООО «РОМАШКА»')
        ->and($founders->items[1]->share)->toBe('50');
});

it('не берёт ЕГРЮЛ, когда Credinform дал учредителей', function () {
    $founders = Founders::fromArray([
        'naturalPersonList' => [['lastNameRu' => 'ИВАНОВ', 'share' => 100]],
        'shareholderUnifiedStateRegisterList' => [[
            'foundersInRegisterList' => [['nameRu' => 'ПЕТРОВ ПЁТР']],
        ]],
    ]);

    expect($founders->items)->toHaveCount(1)
        ->and($founders->items[0]->name)->toBe('ИВАНОВ');
});

it('компактный вид рисует ФЛ, ЮЛ, «прочих» и архив', function () {
    $founders = new Founders([
        new FounderEntry(
            type: FounderEntry::PERSON,
            name: 'ИВАНОВ ИВАН ИВАНОВИЧ',
            share: '60',
            shareSince: CarbonImmutable::parse('2019-01-31'),
            taxNumber: '000000000000',
            nationality: 'RU',
        ),
        new FounderEntry(
            type: FounderEntry::COMPANY,
            name: 'АКЦИОНЕРНОЕ ОБЩЕСТВО «РОМАШКА»',
            share: '30',
            taxNumber: '0000000000',
        ),
        new FounderEntry(type: FounderEntry::OTHER, name: 'Прочие', share: '0.01'),
        new FounderEntry(
            type: FounderEntry::PERSON,
            name: 'АРХИВНЫЙ ПЁТР',
            share: '10',
            beginDate: CarbonImmutable::parse('2010-01-01'),
            endDate: CarbonImmutable::parse('2020-01-01'),
        ),
    ]);

    $html = Blade::render('<x-globas::founders :section="$section" variant="compact" />', ['section' => $founders]);

    expect($html)->toContain('60% Иванов Иван Иванович (ИНН 000000000000)')
        ->and($html)->toContain('с 31.01.2019')
        ->and($html)->toContain('30% АО «РОМАШКА» 0000000000')
        ->and($html)->toContain('0.01% Прочие')
        ->and($html)->toContain('с 01.01.2010 по 01.01.2020')
        ->and($html)->not->toContain('Не указан');
});

it('карточный вид: типы, количество «прочих», ссылка ЮЛ и нерезидент', function () {
    config(['globas.links.company' => '?inn={inn}']);

    $founders = new Founders([
        new FounderEntry(
            type: FounderEntry::PERSON,
            name: 'ИВАНОВ ИВАН',
            share: '50',
            taxNumber: '000000000000',
            nationality: 'RU',
        ),
        new FounderEntry(
            type: FounderEntry::COMPANY,
            name: 'АО «РОМАШКА»',
            share: '50',
            taxNumber: '0000000000',
            countryCode: 'CY',
        ),
        new FounderEntry(type: FounderEntry::OTHER, name: 'Прочие', share: '0.01', count: 3),
    ]);

    $html = Blade::render('<x-globas::founders :section="$section" />', ['section' => $founders]);

    expect($html)->toContain('доля 50%')
        ->and($html)->toContain('ИНН 000000000000')
        // у ФЛ ИНН текстом, у ЮЛ — ссылкой
        ->and($html)->not->toContain('href="?inn=000000000000"')
        ->and($html)->toContain('href="?inn=0000000000"')
        ->and($html)->toContain('нерезидент (CY)')
        ->and($html)->toContain('прочие')
        ->and($html)->toContain('Прочие (3)');
});

it('129-ФЗ: сводная запись «прочих» без ключевых слов скрыта фразой в обоих видах', function () {
    app()->setLocale('ru');

    $founders = Founders::fromArray(['otherList' => [[
        'description' => 'Прочие',
        'share' => 100,
        'isAccessDenied' => true,
    ]]]);

    $phrase = __('globas::globas.management.access_denied');

    foreach (['cards', 'compact'] as $variant) {
        $html = Blade::render('<x-globas::founders :section="$section" variant="'.$variant.'" />', ['section' => $founders]);

        expect($html)->toContain($phrase)
            ->and($html)->not->toContain('Прочие');
    }
});
