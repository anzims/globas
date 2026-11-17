<?php

declare(strict_types=1);

use Anzims\Globas\GlobasManager;
use Anzims\Globas\Livewire\CompanyCardBlock;
use Anzims\Globas\Livewire\EmployeesBlock;
use Anzims\Globas\Livewire\ManagementBlock;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeCompany(): void
{
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*BasicInformation*' => dataResponse([
            'shortName' => 'ООО «Ромашка»',
            'status' => ['name' => 'Действующее'],
        ]),
        '*ManagementByUnifiedStateRegister*' => dataResponse([
            'managementList' => [
                ['nameRu' => 'Иванов Иван Иванович', 'managementPosition' => 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР', 'beginDate' => '2019-01-10T00:00:00'],
            ],
        ]),
        '*NumberOfEmployees*' => dataResponse([
            'employeesNumberList' => [
                ['dataDate' => '2024-01-01T00:00:00', 'number' => 120, 'source' => 'По данным ФНС'],
            ],
        ]),
    ]);
}

it('закэшированный блок отдаёт данные в первом HTML и не делает HTTP', function () {
    fakeCompany();

    app(GlobasManager::class)->management('7100000000');

    $before = sentTimes('ManagementByUnifiedStateRegister');

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->assertSee('Иванов Иван Иванович')
        ->assertDontSee('wire:init', false);

    expect(sentTimes('ManagementByUnifiedStateRegister'))->toBe($before);
});

it('холодный блок рисует скелетон и грузится ровно одним запросом', function () {
    fakeCompany();

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->assertSee('Руководство')
        ->assertSee('wire:init="load"', false)
        ->assertDontSee('Иванов Иван Иванович')
        ->call('load')
        ->assertSee('Иванов Иван Иванович');

    expect(sentTimes('ManagementByUnifiedStateRegister'))->toBe(1);
});

it('блок работает отдельно: карточка и ССЧ', function () {
    fakeCompany();

    Livewire::test(CompanyCardBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('ООО «Ромашка»')
        ->assertSee('7100000000');

    Livewire::test(EmployeesBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSee('120');
});

it('ошибка API показывается в блоке, а не летит исключением', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*ManagementByUnifiedStateRegister*' => Http::response(['commentRu' => 'Сервис недоступен'], 503),
    ]);

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertSet('state', 'error')
        ->assertSee('Не удалось загрузить');
});

it('компания не найдена — пустое состояние, а не ошибка', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => []]),
    ]);

    Livewire::test(EmployeesBlock::class, ['inn' => '9999999999'])
        ->call('load')
        ->assertSet('state', 'empty');
});

it('строки API экранируются', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*ManagementByUnifiedStateRegister*' => dataResponse([
            'managementList' => [
                ['nameRu' => '<script>alert(1)</script>', 'managementPosition' => 'ДИРЕКТОР'],
            ],
        ]),
    ]);

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])
        ->call('load')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('в snapshot блока нет сырых данных', function () {
    fakeCompany();

    $component = Livewire::test(ManagementBlock::class, ['inn' => '7100000000'])->call('load');

    $snapshot = json_encode($component->__get('snapshot'));

    expect(strlen((string) $snapshot))->toBeLessThan(32768)
        ->and($snapshot)->not->toContain('managementList')
        ->and($snapshot)->not->toContain('Иванов');
});
