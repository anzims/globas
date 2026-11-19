<?php

declare(strict_types=1);

use Anzims\Globas\Livewire\ManagementBlock;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Фейк API руководства: ОПФ в строке поиска, секция ЕГРЮЛ и архив Credinform.
 *
 * `null` в первом параметре — секция ЕГРЮЛ пуста (так приходит для ИП
 * и для компаний без данных раздела).
 *
 * @param  list<array<string, mixed>>|null  $managementList
 * @param  array<string, mixed>  $credinform
 */
function fakeManagementHttp(string $legalForm, ?array $managementList, array $credinform = []): void
{
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response([
            'companyDataList' => [companyRow(overrides: ['legalForm' => $legalForm])],
        ]),
        '*ManagementByUnifiedStateRegister*' => Http::response([
            'data' => $managementList === null ? null : ['managementList' => $managementList],
        ]),
        '*ManagementByCredinform*' => dataResponse($credinform + [
            'naturalPersonList' => [],
            'companyList' => [],
        ]),
    ]);
}

it('ИП: пустая секция руководства — блока нет ни в одном виде', function () {
    app()->setLocale('ru');

    foreach (['compact', 'cards'] as $variant) {
        fakeManagementHttp('Индивидуальный предприниматель', null);

        $html = Livewire::test(ManagementBlock::class, ['inn' => '7100000000', 'variant' => $variant])
            ->call('load')
            ->html();

        expect($html)->not->toContain('Руководитель')
            ->and($html)->not->toContain('нет данных')
            ->and($html)->not->toContain('Не удалось загрузить')
            ->and($html)->not->toContain(__('globas::globas.management.no_distribution'));
    }
});

it('ИП: с руководителем блок показывается', function () {
    app()->setLocale('ru');

    fakeManagementHttp('Индивидуальный предприниматель', [
        ['nameRu' => 'ИВАНОВ ИВАН', 'managementPosition' => 'Директор', 'beginDate' => '2020-01-01T00:00:00'],
    ]);

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000', 'variant' => 'compact'])
        ->call('load')
        ->assertSee('Иванов Иван')
        ->assertSee('директор')
        ->assertSee('с 01.01.2020');
});

it('ООО: пустая секция руководства — плашка остаётся', function () {
    app()->setLocale('ru');

    fakeManagementHttp('Общество с ограниченной ответственностью', null);

    foreach (['compact', 'cards'] as $variant) {
        Livewire::test(ManagementBlock::class, ['inn' => '7100000000', 'variant' => $variant])
            ->call('load')
            ->assertSee(__('globas::globas.management.no_distribution'));
    }
});

it('пустая секция ЕГРЮЛ: архив Credinform всё равно показывается', function () {
    app()->setLocale('ru');

    fakeManagementHttp('Общество с ограниченной ответственностью', null, [
        'naturalPersonList' => [
            [
                'lastNameRu' => 'ПЕТРОВ',
                'firstNameRu' => 'ПЁТР',
                'beginDate' => '2010-01-01T00:00:00',
                'endDate' => '2019-01-01T00:00:00',
                'managementPosition' => ['name' => 'ДИРЕКТОР'],
                'taxNumber' => '000000000000',
            ],
        ],
    ]);

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('Архив изменений руководителей')
        ->assertSee('Петров Пётр')
        ->assertSee('с 01.01.2010 по 01.01.2019')
        ->assertSee('000000000000');
});

it('пустая секция ЕГРЮЛ: действующий руководитель берётся из Credinform', function () {
    app()->setLocale('ru');

    fakeManagementHttp('Общество с ограниченной ответственностью', null, [
        'naturalPersonList' => [
            [
                'lastNameRu' => 'СИДОРОВ',
                'firstNameRu' => 'СИДОР',
                'isMain' => true,
                'appointmentDate' => '2021-03-04T00:00:00',
                'managementPosition' => ['name' => 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР'],
                'taxNumber' => '000000000000',
            ],
        ],
    ]);

    $html = Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('Сидоров Сидор')
        ->assertSee('генеральный директор')
        ->assertSee('с 04.03.2021')
        ->html();

    expect($html)->not->toContain(__('globas::globas.management.no_distribution'));
});

it('ИП: пустая секция ЕГРЮЛ скрывает блок и при архиве Credinform', function () {
    app()->setLocale('ru');

    fakeManagementHttp('Индивидуальный предприниматель', null, [
        'naturalPersonList' => [
            [
                'lastNameRu' => 'ПЕТРОВ',
                'firstNameRu' => 'ПЁТР',
                'beginDate' => '2010-01-01T00:00:00',
                'endDate' => '2019-01-01T00:00:00',
                'managementPosition' => ['name' => 'ДИРЕКТОР'],
            ],
        ],
    ]);

    $html = Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->html();

    expect($html)->not->toContain('Руководитель')
        ->and($html)->not->toContain('Архив изменений руководителей')
        ->and($html)->not->toContain('Петров Пётр');
});

it('несколько должностей: все строки, точные дубли по человеку и дате отброшены', function () {
    app()->setLocale('ru');

    fakeManagementHttp('Общество с ограниченной ответственностью', [
        [
            'nameRu' => 'ИВАНОВ ИВАН ИВАНОВИЧ',
            'taxNumber' => '000000000000',
            'managementPosition' => 'Директор',
            'beginDate' => '2015-01-01T00:00:00',
        ],
        [
            'nameRu' => 'ИВАНОВ ИВАН ИВАНОВИЧ',
            'taxNumber' => '000000000000',
            'managementPosition' => 'Генеральный директор',
            'beginDate' => '2020-01-01T00:00:00',
        ],
        // Точный дубль второй записи.
        [
            'nameRu' => 'ИВАНОВ ИВАН ИВАНОВИЧ',
            'taxNumber' => '000000000000',
            'managementPosition' => 'Генеральный директор',
            'beginDate' => '2020-01-01T00:00:00',
        ],
    ]);

    $html = Livewire::test(ManagementBlock::class, ['inn' => '7100000000', 'variant' => 'compact'])
        ->call('load')
        ->html();

    expect($html)->toContain('директор')
        ->and($html)->toContain('генеральный директор')
        ->and(substr_count($html, 'с 01.01.2015'))->toBe(1)
        ->and(substr_count($html, 'с 01.01.2020'))->toBe(1);
});
