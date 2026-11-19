<?php

declare(strict_types=1);

use Anzims\Globas\Data\Activities;
use Anzims\Globas\Data\ActivityItem;
use Anzims\Globas\Data\Arbitrage;
use Anzims\Globas\Data\ArbitrageRow;
use Anzims\Globas\Data\BalanceSheetEntry;
use Anzims\Globas\Data\BalanceSheets;
use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CapitalEntry;
use Anzims\Globas\Data\CapitalHistory;
use Anzims\Globas\Data\CompanyIdentity;
use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Data\EmployeeCount;
use Anzims\Globas\Data\Employees;
use Anzims\Globas\Data\FounderEntry;
use Anzims\Globas\Data\Founders;
use Anzims\Globas\Data\LeaseNotification;
use Anzims\Globas\Data\Leasing;
use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementArchive;
use Anzims\Globas\Data\ManagementArchiveEntry;
use Anzims\Globas\Data\ManagementPerson;
use Anzims\Globas\Data\RecommendedLists;
use Anzims\Globas\Data\SuspendedAccounts;
use Anzims\Globas\Data\SuspendedDecision;
use Anzims\Globas\Livewire\ManagementBlock;
use Anzims\Globas\Support\RankedNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function compactManagement(): Management
{
    return new Management([
        new ManagementPerson(name: 'Иванов Иван', position: 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР'),
    ]);
}

it('компактная строка содержит метку и значение', function () {
    $html = Blade::render('<x-globas::management :section="$section" variant="compact" />', [
        'section' => compactManagement(),
    ]);

    expect($html)->toContain('<th scope="row"')
        ->and($html)->toContain('Руководитель')
        ->and($html)->toContain('Иванов Иван');
});

it('пустая секция в компактном виде даёт «нет данных»', function () {
    $html = Blade::render('<x-globas::founders :section="$section" variant="compact" />', [
        'section' => new Founders,
    ]);

    expect($html)->toContain('нет данных');
});

it('пустая summary-секция ничего не рисует', function () {
    $html = Blade::render('<x-globas::employees :section="$section" variant="summary" />', [
        'section' => new Employees,
    ]);

    expect(trim($html))->toBe('');
});

it('ИП не показывает КПП, ООО — показывает', function () {
    $identity = new CompanyIdentity(companyId: 'guid', name: 'Компания', taxNumber: '7100000000');

    $ip = new BasicInformation(
        shortName: 'ИП ГАСПАРЯН',
        legalForm: 'Индивидуальный предприниматель',
        taxNumber: '7100000000',
        registrationNumber: '1027400000000',
        taxRegistrationReasonCode: '740001001',
    );

    $ipHtml = Blade::render('<x-globas::company-card :identity="$identity" :basic="$basic" variant="header" />', [
        'identity' => $identity,
        'basic' => $ip,
    ]);

    expect($ipHtml)->toContain('ИНН')
        ->and($ipHtml)->not->toContain('КПП');

    $ooo = new BasicInformation(
        shortName: 'ООО «Ромашка»',
        legalForm: 'Общество с ограниченной ответственностью',
        taxNumber: '7100000000',
        registrationNumber: '1027400000000',
        taxRegistrationReasonCode: '740001001',
    );

    $oooHtml = Blade::render('<x-globas::company-card :identity="$identity" :basic="$basic" variant="header" />', [
        'identity' => $identity,
        'basic' => $ooo,
    ]);

    expect($oooHtml)->toContain('КПП');
});

it('компактный лизинг без кнопок и ссылок', function () {
    $leasing = new Leasing([
        new LeaseNotification(
            type: 'Договор лизинга',
            date: CarbonImmutable::parse('2025-01-01'),
            identifier: 'id-1',
        ),
    ]);

    $html = Blade::render('<x-globas::lizing :section="$section" variant="compact" />', [
        'section' => $leasing,
    ]);

    expect($html)->toContain('Лизинг')
        ->and($html)->not->toContain('wire:click')
        ->and($html)->not->toContain('<button')
        ->and($html)->not->toContain('<a ');
});

it('Livewire-блок принимает вариант compact', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*ManagementByCredinform*' => dataResponse(['naturalPersonList' => []]),
        '*ManagementByUnifiedStateRegister*' => dataResponse([
            'managementList' => [
                ['nameRu' => 'Петров Пётр', 'managementPosition' => 'ДИРЕКТОР'],
            ],
        ]),
    ]);

    Livewire::test(ManagementBlock::class, ['inn' => '7100000000', 'variant' => 'compact'])
        ->call('load')
        ->assertSet('variant', 'compact')
        ->assertSee('Петров Пётр')
        ->assertSee('<th scope="row"', false);
});

it('в compact snapshot нет сырого JSON', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*ManagementByCredinform*' => dataResponse(['naturalPersonList' => []]),
        '*ManagementByUnifiedStateRegister*' => dataResponse([
            'managementList' => [['nameRu' => 'Петров Пётр', 'managementPosition' => 'ДИРЕКТОР']],
        ]),
    ]);

    $component = Livewire::test(ManagementBlock::class, ['inn' => '7100000000', 'variant' => 'compact'])
        ->call('load');

    $snapshot = (string) json_encode($component->__get('snapshot'));

    expect($snapshot)->not->toContain('managementList')
        ->and($snapshot)->not->toContain('Петров');
});

it('учредители: доля, ФИО, ИНН и дата; у компании без слова ИНН', function () {
    $founders = new Founders([
        new FounderEntry(
            type: 'person',
            name: 'ИВАНОВ ИВАН ИВАНОВИЧ',
            share: '100',
            shareSince: CarbonImmutable::parse('2019-01-31'),
            taxNumber: '000000000000',
        ),
        new FounderEntry(
            type: 'company',
            name: 'АО «РОМАШКА ПЛЮС»',
            share: '100',
            shareSince: CarbonImmutable::parse('2026-02-04'),
            taxNumber: '0000000000',
        ),
    ]);

    $html = Blade::render('<x-globas::founders :section="$section" variant="compact" />', ['section' => $founders]);

    expect($html)->toContain('100% Иванов Иван Иванович (ИНН 000000000000)')
        ->and($html)->toContain('с 31.01.2019')
        // ЮЛ: только LegalForms, регистр не меняется.
        ->and($html)->toContain('100% АО «РОМАШКА ПЛЮС» 0000000000')
        ->and($html)->toContain('с 04.02.2026')
        ->and($html)->not->toContain('Ромашка Плюс')
        ->and(substr_count($html, 'ИНН'))->toBe(1);
});

it('ИНН учредителя-ЮЛ — ссылка при заданном шаблоне', function () {
    config(['globas.links.company' => '?inn={inn}']);

    $founders = new Founders([
        new FounderEntry(
            type: 'company',
            name: 'АО «РОМАШКА ПЛЮС»',
            share: '100',
            taxNumber: '0000000000',
        ),
    ]);

    $html = Blade::render('<x-globas::founders :section="$section" variant="compact" />', ['section' => $founders]);

    expect($html)->toContain('href="?inn=0000000000"')
        ->and($html)->toContain('target="_blank"')
        ->and($html)->toContain('class="link"');
});

it('арбитраж: сообщения об отсутствии и сводка ответчика', function () {
    $empty = Blade::render('<x-globas::arbitrage :section="$section" variant="compact" />', [
        'section' => new Arbitrage,
    ]);
    expect($empty)->toContain('Данные об арбитражных делах отсутствуют');

    $old = Blade::render('<x-globas::arbitrage :section="$section" variant="compact" />', [
        'section' => new Arbitrage([
            new ArbitrageRow(year: 2010, side: 'В качестве ответчика', count: 5, sum: 1000),
        ]),
    ]);
    expect($old)->toContain('Арбитражных дел в этом и трех предыдущих годах нет');

    $now = Blade::render('<x-globas::arbitrage :section="$section" variant="compact" />', [
        'section' => new Arbitrage([
            new ArbitrageRow(
                year: CarbonImmutable::now()->year,
                side: 'В качестве ответчика',
                count: 3,
                sum: 147826,
            ),
        ]),
    ]);
    expect($now)->toContain('Является ответчиком в арбитражных делах')
        ->and($now)->toContain('в текущем году дел 3 на сумму 147.83 тыс. р.')
        ->and($now)->toContain('bg-red-600');
});

it('арбитраж: каскад цветов и ранги для дел за прошлые годы', function () {
    $nowYear = CarbonImmutable::now()->year;

    $section = new Arbitrage([
        new ArbitrageRow(year: $nowYear, side: 'В качестве ответчика', count: 27, sum: 473970000),
        new ArbitrageRow(year: $nowYear - 1, side: 'В качестве ответчика', count: 109, sum: 1140000000),
        new ArbitrageRow(year: $nowYear - 4, side: 'В качестве ответчика', count: 339, sum: 626030000),
    ]);

    $html = Blade::render('<x-globas::arbitrage :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('bg-yellow-500')
        ->and($html)->not->toContain('mt-0.5')
        ->and($html)->toContain('в текущем году дел 27 на сумму 473.97 млн р.')
        ->and($html)->toContain('за 3 предшествующих года дел 109 на сумму 1.14 млрд р.')
        ->and($html)->toContain('За все время в качестве ответчика арбитражных дел 475 на сумму 2.24 млрд р.');
});

it('лизинг: таблица типов с итогами', function () {
    $leasing = new Leasing([
        new LeaseNotification(type: 'Договор лизинга', date: CarbonImmutable::now(), identifier: 'a'),
        new LeaseNotification(type: 'Договор лизинга', date: CarbonImmutable::now()->subYears(5), identifier: 'b'),
        new LeaseNotification(type: 'Прекращение договора финансовой аренды (лизинга)', date: CarbonImmutable::now(), identifier: 'c'),
    ]);

    $html = Blade::render('<x-globas::lizing :section="$section" variant="compact" />', ['section' => $leasing]);

    expect($html)->toContain('Тип сообщения')
        ->and($html)->toContain('За 3 года')
        ->and($html)->toContain('За 12 мес')
        ->and($html)->toContain('ИТОГО:')
        ->and($html)->toContain('Договор лизинга');
});

it('регламентная проверка: группы по типу критерия с расшифровкой', function () {
    $report = CriteriaReport::fromArray([
        'detectedCriteriaList' => [
            ['name' => 'Массовый адрес', 'criteriaTypeDescription' => 'Критерии, требующие внимания', 'comment' => 'Адрес используется многими'],
            ['name' => 'Нет отчётности', 'criteriaTypeDescription' => 'Критерии активности'],
        ],
    ]);

    $html = Blade::render('<x-globas::criteria-report :section="$section" variant="compact" />', ['section' => $report]);

    expect($html)->toContain('Критерии, требующие внимания')
        ->and($html)->toContain('Критерии активности')
        ->and($html)->toContain('Массовый адрес')
        ->and($html)->toContain('Адрес используется многими');
});

it('блокировка счетов: нет данных, решения отсутствуют, список решений', function () {
    $this->travelTo(CarbonImmutable::parse('2026-02-10 12:00:00'));

    $none = Blade::render('<x-globas::suspended-accounts :section="$section" variant="compact" />', [
        'section' => new SuspendedAccounts(dataExists: false),
    ]);
    expect($none)->toContain('нет данных')
        ->and($none)->toContain('bg-yellow-100');

    $fresh = Blade::render('<x-globas::suspended-accounts :section="$section" variant="compact" />', [
        'section' => new SuspendedAccounts(
            dataExists: true,
            decisionsExist: false,
            lastUpdateDate: CarbonImmutable::parse('2026-02-10 08:00:00'),
        ),
    ]);
    expect($fresh)->toContain('На 10.02.2026')
        ->and($fresh)->toContain('отсутствуют')
        ->and($fresh)->toContain('bg-green-100')
        ->and($fresh)->not->toContain('ожидается');

    $stale = Blade::render('<x-globas::suspended-accounts :section="$section" variant="compact" />', [
        'section' => new SuspendedAccounts(
            dataExists: true,
            decisionsExist: false,
            lastUpdateDate: CarbonImmutable::parse('2026-01-10 09:30:00'),
        ),
    ]);
    expect($stale)->toContain('На 10.01.2026')
        ->and($stale)->toContain('отсутствуют')
        ->and($stale)->toContain('Данные сервиса Globas обновлены 10.01.2026 09:30')
        ->and($stale)->toContain('Обновление за 10.02.2026 ожидается')
        ->and($stale)->toContain('bg-yellow-100');

    $list = Blade::render('<x-globas::suspended-accounts :section="$section" variant="compact" />', [
        'section' => new SuspendedAccounts(
            dataExists: true,
            decisionsExist: true,
            lastUpdateDate: CarbonImmutable::parse('2026-02-10 08:00:00'),
            decisions: [
                new SuspendedDecision(
                    decisionDate: CarbonImmutable::parse('2026-02-02'),
                    placedAt: CarbonImmutable::parse('2026-02-03 14:05:00'),
                    number: '12-3',
                    basis: 'Неисполнение обязанности',
                ),
            ],
        ),
    ]);
    expect($list)->toContain('12-3 от 02.02.2026')
        ->and($list)->toContain('имеются решения ФНС о приостановлении операций по счетам (1)')
        ->and($list)->toContain('Неисполнение обязанности')
        ->and($list)->toContain('Дата размещения информации в сервисе ФНС: 03.02.2026 14:05 (Мск)')
        ->and($list)->toContain('bg-red-100');

    $cards = Blade::render('<x-globas::suspended-accounts :section="$section" variant="cards" />', [
        'section' => new SuspendedAccounts(
            dataExists: true,
            decisionsExist: true,
            lastUpdateDate: CarbonImmutable::parse('2026-02-10 08:00:00'),
            decisions: [
                new SuspendedDecision(
                    decisionDate: CarbonImmutable::parse('2026-02-02'),
                    number: '12-3',
                    basis: 'Неисполнение обязанности',
                ),
            ],
        ),
    ]);
    expect($cards)->toContain('Блокировка счетов')
        ->and($cards)->toContain('12-3 от 02.02.2026')
        ->and($cards)->toContain('Неисполнение обязанности')
        ->and($cards)->toContain('bg-red-100');

    $this->travelBack();
});

it('правая колонка: ССЧ, капитал и три строки финансов', function () {
    $employees = new Employees([new EmployeeCount(
        dataDate: CarbonImmutable::parse('2025-12-31'),
        number: 92,
        source: 'По данным ФНС',
    )]);
    $employeesHtml = Blade::render('<x-globas::employees :section="$section" variant="summary" />', ['section' => $employees]);

    expect($employeesHtml)->toContain('Среднесписочная численность')
        ->and($employeesHtml)->toContain('92 чел. · 31.12.2025')
        ->and($employeesHtml)->toContain('p-3');

    $capital = new CapitalHistory([new CapitalEntry(
        date: CarbonImmutable::parse('2019-01-31'),
        value: '10000',
        currencyCode: '₽',
    )]);
    $capitalHtml = Blade::render('<x-globas::capital :section="$section" variant="summary" />', ['section' => $capital]);

    expect($capitalHtml)->toContain('Уставный капитал')
        ->and($capitalHtml)->toContain('31.01.2019')
        ->and($capitalHtml)->toContain('10000₽');

    $balance = new BalanceSheets([new BalanceSheetEntry(
        year: 2025,
        revenue: RankedNumber::from(454206000),
        profit: RankedNumber::from(-48000),
        fixedAssets: RankedNumber::from(2500000),
    )]);
    $html = Blade::render('<x-globas::balance :section="$section" variant="summary" />', ['section' => $balance]);

    expect($html)->toContain('Финансы')
        ->and($html)->toContain('Выручка')
        ->and($html)->toContain('454 206 000 ₽')
        ->and($html)->toContain('Чистая прибыль')
        ->and($html)->toContain('-48 000 ₽')
        ->and($html)->toContain('Основные средства')
        ->and($html)->toContain('2 500 000 ₽')
        ->and($html)->toContain('2025');
});

it('руководитель: ограниченный доступ и архив из Credinform', function () {
    app()->setLocale('ru');
    $management = new Management([
        new ManagementPerson(position: 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР', isAccessDenied: true),
    ]);

    $archive = new ManagementArchive([
        new ManagementArchiveEntry(
            date: CarbonImmutable::parse('2019-01-01'),
            name: 'ПЕТРОВ ПЁТР',
            position: 'ДИРЕКТОР',
            beginDate: CarbonImmutable::parse('2010-01-01'),
            endDate: CarbonImmutable::parse('2019-01-01'),
            taxNumber: '504806124436',
        ),
    ]);

    $html = Blade::render('<x-globas::management :section="$section" :archive="$archive" variant="compact" />', [
        'section' => $management,
        'archive' => $archive,
    ]);

    expect($html)->toContain(__('globas::globas.management.access_denied'))
        ->and($html)->toContain('Архив изменений руководителей')
        ->and($html)->toContain('Петров Пётр')
        ->and($html)->toContain('директор')
        ->and($html)->toContain('с 01.01.2010 по 01.01.2019')
        ->and($html)->toContain('504806124436');
});

it('у деятельности метка «Отрасль»', function () {
    $activities = new Activities([
        new ActivityItem(isMain: true, industry: 'Производство'),
    ]);

    $html = Blade::render('<x-globas::activities :section="$section" variant="compact" />', ['section' => $activities]);

    expect($html)->toContain('Отрасль')
        ->and($html)->toContain('Производство');
});

it('в отрендеренном HTML нет сломанных Blade-токенов и литералов', function () {
    $samples = [
        Blade::render('<x-globas::management :section="$section" variant="compact" />', ['section' => compactManagement()]),
        Blade::render('<x-globas::founders :section="$section" variant="compact" />', ['section' => new Founders]),
        Blade::render('<x-globas::suspended-accounts :section="$section" variant="compact" />', ['section' => new SuspendedAccounts]),
        Blade::render('<x-globas::employees :section="$section" variant="summary" />', ['section' => new Employees]),
    ];

    foreach ($samples as $html) {
        expect($html)->not->toContain('{--')
            ->and($html)->not->toContain('{ $')
            ->and($html)->not->toContain('--}}');
    }
});

it('во всех шаблонах пакета нет сломанных Blade-токенов', function () {
    $files = glob(__DIR__.'/../../resources/views/**/*.blade.php') ?: [];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $text = (string) file_get_contents($file);

        expect($text)->not->toMatch('/(?<!\{)\{-- /')
            ->and($text)->not->toMatch('/--\}(?!\})/');
    }
});

it('список с rowList раскрывается, без строк — нет details', function () {
    $lists = RecommendedLists::fromArray([
        'listOfRecommendedLists' => [
            [
                'typeListKey' => 'Negative',
                'listName' => 'Риски',
                'listDescription' => 'Выявлены признаки',
                'rowList' => [
                    ['fieldList' => [['fieldName' => 'Суд', 'fieldValue' => 'А40-1']]],
                    ['fieldList' => [['fieldName' => 'Сумма', 'fieldValue' => '1000']]],
                ],
            ],
            ['typeListKey' => 'Positive', 'listName' => 'Надёжный'],
        ],
    ]);

    $html = Blade::render('<x-globas::recommended-lists :section="$section" variant="compact" />', ['section' => $lists]);

    expect($html)->toContain('<details')
        ->and($html)->toContain('Риски')
        ->and($html)->toContain('Выявлены признаки')
        ->and($html)->toContain('Суд:')
        ->and($html)->toContain('А40-1')
        ->and($html)->toContain('Сумма:')
        ->and(substr_count($html, '<details'))->toBe(1);
});

it('финансы: метрика без данных не рисуется', function () {
    $balance = new BalanceSheets([new BalanceSheetEntry(
        year: 2025,
        revenue: RankedNumber::from(454206000),
    )]);

    $html = Blade::render('<x-globas::balance :section="$section" variant="summary" />', ['section' => $balance]);

    expect($html)->toContain('Выручка')
        ->and($html)->not->toContain('Чистая прибыль')
        ->and($html)->not->toContain('Основные средства');
});

it('арбитраж: при нулевых делах за всё время — одна фраза', function () {
    $section = new Arbitrage([
        new ArbitrageRow(year: CarbonImmutable::now()->year, side: 'В качестве ответчика', count: 0, sum: 0),
        new ArbitrageRow(year: CarbonImmutable::now()->year - 2, side: 'В качестве ответчика', count: 0, sum: 0),
    ]);

    $html = Blade::render('<x-globas::arbitrage :section="$section" variant="compact" />', ['section' => $section]);

    expect($html)->toContain('Арбитражные дела отсутствуют')
        ->and($html)->not->toContain('в этом и трех предыдущих годах')
        ->and($html)->not->toContain('За все время');
});

it('статус-блок: подпись «Зарегистрирована» отдельной строкой', function () {
    $identity = new CompanyIdentity(companyId: 'guid', name: 'Компания');
    $basic = new BasicInformation(
        shortName: 'ООО «Ромашка»',
        status: 'Действующее',
        foundationDate: CarbonImmutable::parse('2017-02-15'),
    );

    $html = Blade::render('<x-globas::company-card :identity="$identity" :basic="$basic" variant="summary" />', [
        'identity' => $identity,
        'basic' => $basic,
    ]);

    expect($html)->toContain('<div class="text-sm text-gray-500">Зарегистрирована</div>')
        ->and($html)->toContain('15.02.2017 | 9 лет')
        ->and($html)->toContain('bg-green-100');
});

it('критерии: группа раскрывается details, стиль по id, комментарий с переносом', function () {
    $report = CriteriaReport::fromArray([
        'detectedCriteriaList' => [
            [
                'id' => '230',
                'name' => 'Риск налоговой проверки',
                'criteriaTypeDescription' => 'Критерии, требующие внимания',
                'comment' => "Первая строка\nВторая строка",
            ],
        ],
    ]);

    $html = Blade::render('<x-globas::criteria-report :section="$section" variant="compact" />', ['section' => $report]);

    expect($html)->toContain('<details')
        ->and($html)->toContain('link-dotted cursor-pointer font-bold')
        ->and($html)->toContain('list-disc')
        ->and($html)->toContain('criteria-item')
        ->and($html)->toContain('text-red-700')
        ->and($html)->toContain('Риск налоговой проверки')
        ->and($html)->toContain('<br />');
});

it('критерии: неизвестный id без стиля', function () {
    $report = CriteriaReport::fromArray([
        'detectedCriteriaList' => [['id' => '999999', 'name' => 'Неизвестный']],
    ]);

    $html = Blade::render('<x-globas::criteria-report :section="$section" variant="compact" />', ['section' => $report]);

    expect($html)->toContain('Неизвестный')
        ->and($html)->not->toContain('text-red-700');
});

it('пустое руководство: подсказка про распределение полномочий вместо «нет данных»', function () {
    app()->setLocale('ru');

    $phrase = __('globas::globas.management.no_distribution');

    foreach (['compact', 'cards'] as $variant) {
        $html = Blade::render('<x-globas::management :section="$section" :variant="$variant" />', [
            'section' => new Management,
            'variant' => $variant,
        ]);

        expect($html)->toContain($phrase)
            ->and($html)->not->toContain('нет данных');
    }

    expect($phrase)->toBe('Информация о распределении полномочий отсутствует в ЕГРЮЛ');
});

it('непустое руководство не содержит подсказку про распределение полномочий', function () {
    app()->setLocale('ru');
    $html = Blade::render('<x-globas::management :section="$section" variant="compact" />', [
        'section' => compactManagement(),
    ]);

    expect($html)->not->toContain(__('globas::globas.management.no_distribution'))
        ->and($html)->toContain('Иванов Иван');
});

it('две позиционные записи как на сайте и плашка после них', function () {
    app()->setLocale('ru');

    $management = Management::fromArray(['managementList' => [
        [
            'nameRu' => 'СУШИНОВ СЕРГЕЙ НИКОЛАЕВИЧ',
            'taxNumber' => '000000000000',
            'managementPosition' => 'Директор',
            'beginDate' => '2009-12-22T00:00:00',
        ],
        [
            'nameRu' => 'СУШИНОВ СЕРГЕЙ НИКОЛАЕВИЧ',
            'taxNumber' => '000000000000',
            'beginDate' => '2004-12-14T00:00:00',
        ],
        // Точный дубль первой записи — отбрасывается.
        [
            'nameRu' => 'СУШИНОВ СЕРГЕЙ НИКОЛАЕВИЧ',
            'taxNumber' => '000000000000',
            'managementPosition' => 'Директор',
            'beginDate' => '2009-12-22T00:00:00',
        ],
    ]]);

    $html = Blade::render('<x-globas::management :section="$section" variant="compact" />', ['section' => $management]);
    $photo = __('globas::globas.management.no_distribution');

    expect($management->current())->toHaveCount(2)
        ->and($management->showsNoDistributionNotice())->toBeTrue()
        ->and($html)->toContain('директор')
        ->and($html)->toContain('с 22.12.2009')
        ->and($html)->toContain('с 14.12.2004')
        ->and(substr_count($html, '22.12.2009'))->toBe(1)
        ->and($html)->toContain($photo)
        ->and(strpos($html, 'с 14.12.2004'))->toBeLessThan(strpos($html, $photo))
        ->and($html)->not->toContain('должность не указана')
        ->and($html)->not->toContain('<details');
});

it('плашку можно выключить конфигом', function () {
    app()->setLocale('ru');
    config(['globas.blocks.management.no_distribution_notice' => false]);

    $management = Management::fromArray(['managementList' => [
        ['nameRu' => 'СУШИНОВ СЕРГЕЙ', 'taxNumber' => '000000000000', 'beginDate' => '2004-12-14T00:00:00'],
    ]]);

    $html = Blade::render('<x-globas::management :section="$section" variant="compact" />', ['section' => $management]);

    expect($html)->not->toContain(__('globas::globas.management.no_distribution'));
});

it('архив Credinform без endDate остаётся пустым', function () {
    $archive = ManagementArchive::fromArray(['naturalPersonList' => [
        ['lastNameRu' => 'СУШИНОВ', 'firstNameRu' => 'СЕРГЕЙ', 'isMain' => true, 'appointmentDate' => '2009-12-22T00:00:00'],
    ]]);

    expect($archive->isEmpty())->toBeTrue();
});

it('доступ ограничен: только фраза, без ФИО, должности и дат', function () {
    app()->setLocale('ru');

    $management = Management::fromArray(['managementList' => [
        [
            'nameRu' => 'СУШИНОВ СЕРГЕЙ',
            'taxNumber' => '000000000000',
            'managementPosition' => 'Директор',
            'beginDate' => '2009-12-22T00:00:00',
            'isAccessDenied' => true,
        ],
    ]]);

    $phrase = __('globas::globas.management.access_denied');

    foreach (['compact', 'cards'] as $variant) {
        $html = Blade::render('<x-globas::management :section="$section" :variant="$variant" />', [
            'section' => $management,
            'variant' => $variant,
        ]);

        expect($html)->toContain($phrase)
            ->and($html)->not->toContain('Сушинов')
            ->and($html)->not->toContain('директор')
            ->and($html)->not->toContain('22.12.2009')
            ->and($html)->not->toContain('000000000000');
    }
});

it('ЮЛ-руководитель не считается закрытым', function () {
    app()->setLocale('ru');

    $management = Management::fromArray(['managementList' => [
        [
            'nameRu' => 'ООО «УПРАВЛЯЮЩАЯ»',
            'managementPosition' => 'УПРАВЛЯЮЩАЯ КОМПАНИЯ',
            'beginDate' => '2020-01-01T00:00:00',
        ],
    ]]);

    $html = Blade::render('<x-globas::management :section="$section" />', ['section' => $management]);

    expect($html)->toContain('ООО «УПРАВЛЯЮЩАЯ»')
        ->and($html)->toContain('ЮЛ')
        ->and($html)->not->toContain(__('globas::globas.management.access_denied'));
});

it('учредитель с ограниченным доступом: фраза в карточном и компактном видах', function () {
    app()->setLocale('ru');

    $founders = new Founders([
        new FounderEntry(type: 'person', name: 'СКРЫТОЕ ФИО', isAccessDenied: true),
    ]);

    $phrase = __('globas::globas.management.access_denied');

    foreach ([['cards', ''], ['compact', ' variant="compact"']] as [$variant, $attr]) {
        $html = Blade::render('<x-globas::founders :section="$section"'.$attr.' />', ['section' => $founders]);

        expect($html)->toContain($phrase)
            ->and($html)->not->toContain('Скрытое')
            ->and($html)->not->toContain('СКРЫТОЕ');
    }
});

it('сводная запись «прочие учредители» с отказом даёт фразу', function () {
    app()->setLocale('ru');

    $founders = Founders::fromArray(['otherList' => [
        [
            'description' => 'Юридические лица',
            'count' => 2,
            'share' => 100,
            'isAccessDenied' => true,
        ],
    ]]);

    expect($founders->items)->toHaveCount(1);

    $html = Blade::render('<x-globas::founders :section="$section" />', ['section' => $founders]);

    expect($html)->toContain(__('globas::globas.management.access_denied'))
        ->and($html)->not->toContain('Учредители не указаны');
});

it('ИП с пустой секцией руководства: строки и блока нет, ошибки нет', function () {
    app()->setLocale('ru');

    foreach (['compact', 'cards'] as $variant) {
        $html = Blade::render('<x-globas::management :section="$section" :variant="$variant" :is-entrepreneur="true" />', [
            'section' => new Management,
            'variant' => $variant,
        ]);

        expect(trim($html))->toBe('')
            ->and($html)->not->toContain('нет данных')
            ->and($html)->not->toContain(__('globas::globas.management.no_distribution'));
    }
});

it('ИП с данными руководства: запись показывается', function () {
    $management = Management::fromArray(['managementList' => [
        [
            'nameRu' => 'ИВАНОВ ИВАН',
            'managementPosition' => 'Директор',
            'beginDate' => '2020-01-01T00:00:00',
        ],
    ]]);

    $html = Blade::render('<x-globas::management :section="$section" variant="compact" :is-entrepreneur="true" />', ['section' => $management]);

    expect($html)->toContain('директор')
        ->and($html)->toContain('с 01.01.2020');
});

it('ООО с пустой секцией: плашка остаётся', function () {
    app()->setLocale('ru');

    $html = Blade::render('<x-globas::management :section="$section" variant="compact" :is-entrepreneur="false" />', [
        'section' => new Management,
    ]);

    expect($html)->toContain(__('globas::globas.management.no_distribution'));
});
