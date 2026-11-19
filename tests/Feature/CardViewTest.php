<?php

declare(strict_types=1);

use Anzims\Globas\Contracts\LinkResolver;
use Anzims\Globas\Data\Activities;
use Anzims\Globas\Data\Addresses;
use Anzims\Globas\Data\Arbitrage;
use Anzims\Globas\Data\ArbitrageRow;
use Anzims\Globas\Data\BalanceSheets;
use Anzims\Globas\Data\BasicInformation;
use Anzims\Globas\Data\CapitalHistory;
use Anzims\Globas\Data\CompanyIdentity;
use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Data\Employees;
use Anzims\Globas\Data\EnforcementProceedings;
use Anzims\Globas\Data\FounderEntry;
use Anzims\Globas\Data\Founders;
use Anzims\Globas\Data\LeaseNotification;
use Anzims\Globas\Data\Leasing;
use Anzims\Globas\Data\Management;
use Anzims\Globas\Data\ManagementPerson;
use Anzims\Globas\Data\RecommendedLists;
use Anzims\Globas\Data\SroParticipations;
use Anzims\Globas\Data\SuspendedAccounts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;

/*
 * Паритет видов: карточка не должна терять того, что показывает компактная
 * строка. Каждый тест сверяет карточку с данными компактного вида.
 */

function cardIdentity(): CompanyIdentity
{
    return new CompanyIdentity(
        companyId: 'guid-1',
        name: 'Компания',
        taxNumber: '7100000000',
        registrationNumber: '1027400000000',
        statisticalNumber: '12345678',
        taxRegistrationReasonCode: '740001001',
        legalForm: 'Общество с ограниченной ответственностью',
    );
}

function cardBasic(): BasicInformation
{
    return new BasicInformation(
        shortName: 'ООО «Ромашка»',
        legalForm: 'Общество с ограниченной ответственностью',
        taxNumber: '7100000000',
        registrationNumber: '1027400000000',
        taxRegistrationReasonCode: '740001001',
        statisticalNumber: '12345678',
    );
}

it('в заголовке реквизиты копируются по клику и остаются текстом без JS', function () {
    $html = Blade::render('<x-globas::company-card :identity="$identity" :basic="$basic" variant="header" />', [
        'identity' => cardIdentity(),
        'basic' => cardBasic(),
    ]);

    expect($html)->toContain('role="button"')
        ->and($html)->toContain('tabindex="0"')
        ->and($html)->toContain('x-on:click="copy()"')
        ->and($html)->toContain('aria-label="ИНН 7100000000 — скопировать"')
        ->and($html)->toContain('aria-label="ОГРН 1027400000000 — скопировать"')
        ->and($html)->toContain('aria-label="КПП 740001001 — скопировать"')
        ->and($html)->toContain('aria-label="ОКПО 12345678 — скопировать"')
        ->and($html)->toContain('aria-label="gID guid-1 — скопировать"')
        ->and($html)->toContain('>7100000000<')
        ->and($html)->not->toContain('<button');
});

it('карточка компании показывает gID и копирует идентификаторы', function () {
    $html = Blade::render('<x-globas::company-card :identity="$identity" :basic="$basic" />', [
        'identity' => cardIdentity(),
        'basic' => cardBasic(),
    ]);

    expect($html)->toContain('<dt class="text-ui-muted">gID</dt>')
        ->and($html)->toContain('aria-label="gID guid-1 — скопировать"')
        ->and($html)->toContain('aria-label="ИНН 7100000000 — скопировать"')
        ->and($html)->toContain('aria-label="ОКПО 12345678 — скопировать"')
        // ОПФ — текст, а не реквизит для копирования.
        ->and($html)->not->toContain('aria-label="ОПФ');
});

it('карточная доска собирает все блоки в порядке компакта', function () {
    $html = Blade::render(<<<'BLADE'
        <x-globas::board>
            <x-globas::company-card :identity="$identity" :basic="$basic" />
            <x-globas::addresses :section="$addresses" />
            <x-globas::activities :section="$activities" />
            <x-globas::management :section="$management" />
            <x-globas::founders :section="$founders" />
            <x-globas::suspended-accounts :section="$suspended" />
            <x-globas::arbitrage :section="$arbitrage" />
            <x-globas::enforcement :section="$enforcement" />
            <x-globas::sro :section="$sro" />
            <x-globas::lizing :section="$leasing" />
            <x-globas::recommended-lists :section="$lists" />
            <x-globas::criteria-report :section="$criteria" />
            <x-globas::employees :section="$employees" />
            <x-globas::capital :section="$capital" />
            <x-globas::balance :section="$balance" />
        </x-globas::board>
        BLADE, [
        'identity' => cardIdentity(),
        'basic' => cardBasic(),
        'addresses' => new Addresses,
        'activities' => new Activities,
        'management' => new Management,
        'founders' => new Founders,
        'suspended' => new SuspendedAccounts,
        'arbitrage' => new Arbitrage,
        'enforcement' => new EnforcementProceedings,
        'sro' => new SroParticipations,
        'leasing' => new Leasing,
        'lists' => new RecommendedLists,
        'criteria' => new CriteriaReport,
        'employees' => new Employees,
        'capital' => new CapitalHistory,
        'balance' => new BalanceSheets,
    ]);

    $titles = [
        'Адреса',
        'Деятельность',
        'Руководство',
        'Учредители',
        'Блокировка счетов',
        'Арбитраж',
        'Исполнительные производства',
        'СРО',
        'Лизинг',
        'Рекомендованные списки',
        'Критерии ФНС',
        'Среднесписочная численность',
        'Уставный капитал',
        'Бухгалтерская отчётность',
    ];

    $position = -1;

    foreach ($titles as $title) {
        $at = mb_strpos($html, $title);

        expect($at)->not->toBeFalse()
            ->and($at)->toBeGreaterThan($position);

        $position = $at;
    }
});

it('карточка арбитража повторяет сводку компактного вида', function () {
    $nowYear = CarbonImmutable::now()->year;

    $section = new Arbitrage([
        new ArbitrageRow(year: $nowYear, side: 'В качестве ответчика', count: 27, sum: 473970000),
        new ArbitrageRow(year: $nowYear - 1, side: 'В качестве ответчика', count: 109, sum: 1140000000),
    ]);

    $html = Blade::render('<x-globas::arbitrage :section="$section" variant="cards" />', ['section' => $section]);

    expect($html)->toContain('bg-yellow-500')
        ->and($html)->toContain('в текущем году дел 27 на сумму 473.97 млн р.')
        ->and($html)->toContain('за 3 предшествующих года дел 109 на сумму 1.14 млрд р.')
        ->and($html)->toContain('За все время в качестве ответчика арбитражных дел 136 на сумму 1.61 млрд р.');

    $empty = Blade::render('<x-globas::arbitrage :section="$section" variant="cards" />', [
        'section' => new Arbitrage,
    ]);

    expect($empty)->toContain('Данные об арбитражных делах отсутствуют');
});

it('карточка лизинга показывает статистику типов и сообщения', function () {
    $leasing = new Leasing([
        new LeaseNotification(type: 'Договор лизинга', date: CarbonImmutable::now(), identifier: 'id-1'),
        new LeaseNotification(type: 'Договор лизинга', date: CarbonImmutable::now()->subYears(5)),
    ]);

    $html = Blade::render('<x-globas::lizing :section="$section" variant="cards" />', ['section' => $leasing]);

    expect($html)->toContain('Тип сообщения')
        ->and($html)->toContain('За 3 года')
        ->and($html)->toContain('За 12 мес')
        ->and($html)->toContain('ИТОГО:')
        ->and($html)->toContain('Договор лизинга')
        ->and($html)->toContain('Показать полный текст')
        ->and($html)->toContain('wire:click="showFullText');
});

it('карточка регламентной проверки повторяет стиль и расшифровку', function () {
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

    $html = Blade::render('<x-globas::criteria-report :section="$section" variant="cards" />', ['section' => $report]);

    expect($html)->toContain('criteria-item')
        ->and($html)->toContain('text-red-700')
        ->and($html)->toContain('Риск налоговой проверки')
        ->and($html)->toContain('<br />');
});

it('карточка списков раскрывает строки и сохраняет ссылку', function () {
    app()->instance(LinkResolver::class, new class implements LinkResolver
    {
        public function listUrl(?string $typeKey, ?string $name): ?string
        {
            return $typeKey === null ? null : '/lists/'.mb_strtolower($typeKey);
        }

        public function company(string $inn): ?string
        {
            return null;
        }
    });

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

    $html = Blade::render('<x-globas::recommended-lists :section="$section" variant="cards" />', ['section' => $lists]);

    expect($html)->toContain('<details')
        ->and($html)->toContain('Выявлены признаки')
        ->and($html)->toContain('Суд')
        ->and($html)->toContain('А40-1')
        ->and($html)->toContain('Сумма')
        ->and($html)->toContain('1000')
        ->and($html)->toContain('href="/lists/positive"')
        ->and($html)->toContain('Надёжный');

    $empty = Blade::render('<x-globas::recommended-lists :section="$section" variant="cards" />', [
        'section' => new RecommendedLists,
    ]);

    expect($empty)->toContain('Не включена в списки');
});

it('карточки приводят ФИО к нормальному регистру, а названия ЮЛ не трогают', function () {
    $management = new Management([
        new ManagementPerson(name: 'ИВАНОВ ИВАН', position: 'ГЕНЕРАЛЬНЫЙ ДИРЕКТОР'),
        new ManagementPerson(name: 'ООО «УПРАВЛЯЮЩАЯ»', position: 'УПРАВЛЯЮЩАЯ КОМПАНИЯ', isCompany: true),
    ]);

    $html = Blade::render('<x-globas::management :section="$section" variant="cards" />', ['section' => $management]);

    expect($html)->toContain('Иванов Иван')
        ->and($html)->toContain('ООО «УПРАВЛЯЮЩАЯ»')
        ->and($html)->not->toContain('ООО «Управляющая»');

    $founders = new Founders([
        new FounderEntry(type: 'person', name: 'ИВАНОВ ИВАН ИВАНОВИЧ', share: '100'),
    ]);

    $foundersHtml = Blade::render('<x-globas::founders :section="$section" variant="cards" />', ['section' => $founders]);

    expect($foundersHtml)->toContain('Иванов Иван Иванович');
});
