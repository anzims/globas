<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Временный файл тестовых записей: в CI локального .test-data.local.php нет.
 *
 * @param  list<array<string, mixed>>  $companies
 */
function fixtureDataFile(array $companies): string
{
    $path = tempnam(sys_get_temp_dir(), 'globas-data-');

    file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn ".var_export(['companies' => $companies], true).";\n");

    return $path;
}

/**
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function fixtureCompany(string $inn, string $opf, array $attributes = []): array
{
    return [
        'inn' => $inn,
        'name' => '',
        'attributes' => array_merge(['opf' => $opf], $attributes),
    ];
}

function fakeGlobas(): void
{
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/*' => Http::response(['data' => ['ok' => true]]),
    ]);
}

it('снимает ответы API в JSON-фикстуры', function () {
    $data = fixtureDataFile([fixtureCompany('7100000001', 'ooo')]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--inn' => ['7100000001'], '--data' => $data, '--out' => $out])
        ->assertExitCode(0);

    expect(File::exists($out.'/search.json'))->toBeTrue()
        ->and(File::exists($out.'/management.json'))->toBeTrue()
        ->and(json_decode((string) File::get($out.'/management.json'), true))->toBe(['ok' => true]);

    File::deleteDirectory($out);
    File::delete($data);
});

it('без аргументов показывает список записей и не ходит в сеть', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo'),
        fixtureCompany('7100000002', 'ip'),
    ]);

    Http::fake();

    // Каждая строка таблицы читается одной записью вывода: ожидание
    // на строку проверяется отдельно от строки другого ИНН.
    $this->artisan('globas:fixtures', ['--data' => $data])
        ->expectsOutputToContain('7100000001')
        ->expectsOutputToContain('| ip')
        ->expectsOutputToContain('Выборка:')
        ->assertExitCode(0);

    expect(Http::recorded())->toBeEmpty();

    File::delete($data);
});

it('выбирает по ОПФ', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo'),
        fixtureCompany('7100000002', 'ip'),
    ]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--opf' => 'ip', '--data' => $data, '--out' => $out])->assertExitCode(0);

    expect(sentTimes('SearchCompany'))->toBe(1)
        ->and(File::exists($out.'/search.json'))->toBeTrue();

    File::deleteDirectory($out);
    File::delete($data);
});

it('выбирает по признаку', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo', ['ak' => true]),
        fixtureCompany('7100000002', 'ooo'),
    ]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--attr' => ['ak'], '--data' => $data, '--out' => $out])->assertExitCode(0);

    expect(sentTimes('SearchCompany'))->toBe(1);

    File::deleteDirectory($out);
    File::delete($data);
});

it('запись с ОПФ и признаком попадает в обе выборки', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo', ['ak' => true]),
        fixtureCompany('7100000002', 'ooo'),
    ]);
    $byOpf = sys_get_temp_dir().'/globas-fixtures-'.uniqid();
    $byAttr = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--opf' => 'ooo', '--data' => $data, '--out' => $byOpf])->assertExitCode(0);

    expect(File::isDirectory($byOpf.'/7100000001'))->toBeTrue()
        ->and(File::isDirectory($byOpf.'/7100000002'))->toBeTrue();

    $this->artisan('globas:fixtures', ['--attr' => ['ak'], '--data' => $data, '--out' => $byAttr])->assertExitCode(0);

    expect(File::exists($byAttr.'/search.json'))->toBeTrue();

    File::deleteDirectory($byOpf);
    File::deleteDirectory($byAttr);
    File::delete($data);
});

it('разные опции складываются по И', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo', ['ak' => true]),
        fixtureCompany('7100000002', 'ooo'),
        fixtureCompany('7100000003', 'ao', ['ak' => true]),
    ]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', [
        '--opf' => 'ooo',
        '--attr' => ['ak'],
        '--data' => $data,
        '--out' => $out,
    ])->assertExitCode(0);

    expect(sentTimes('SearchCompany'))->toBe(1)
        ->and(File::exists($out.'/search.json'))->toBeTrue();

    File::deleteDirectory($out);
    File::delete($data);
});

it('--all снимает все записи', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo'),
        fixtureCompany('7100000002', 'ip'),
        fixtureCompany('7100000003', 'ao'),
    ]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--all' => true, '--data' => $data, '--out' => $out])->assertExitCode(0);

    expect(sentTimes('SearchCompany'))->toBe(3)
        ->and(File::isDirectory($out.'/7100000001'))->toBeTrue()
        ->and(File::isDirectory($out.'/7100000003'))->toBeTrue();

    File::deleteDirectory($out);
    File::delete($data);
});

it('без файла данных падает с подсказкой', function () {
    Http::fake();

    $this->artisan('globas:fixtures', ['--data' => sys_get_temp_dir().'/no-such-globas-data.php'])
        ->expectsOutputToContain('--data')
        ->assertExitCode(1);
});

it('сообщает, если под условия не подошла ни одна запись', function () {
    $data = fixtureDataFile([fixtureCompany('7100000001', 'ooo')]);

    Http::fake();

    $this->artisan('globas:fixtures', ['--opf' => 'ao', '--data' => $data])->assertExitCode(1);

    File::delete($data);
});

it('сообщает, если компания не найдена', function () {
    $data = fixtureDataFile([fixtureCompany('7100000001', 'ooo')]);

    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => []]),
    ]);

    $this->artisan('globas:fixtures', ['--inn' => ['7100000001'], '--data' => $data])->assertExitCode(1);

    File::delete($data);
});

it('--attr=management находит запись и складывается с --opf', function () {
    $data = fixtureDataFile([
        fixtureCompany('7100000001', 'ooo', ['management' => 'no-distribution']),
        fixtureCompany('7100000002', 'ooo'),
        fixtureCompany('7100000003', 'ao', ['management' => 'no-distribution']),
    ]);
    $byAttr = sys_get_temp_dir().'/globas-fixtures-'.uniqid();
    $byBoth = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--attr' => ['management'], '--data' => $data, '--out' => $byAttr])
        ->assertExitCode(0);

    expect(File::isDirectory($byAttr.'/7100000001'))->toBeTrue()
        ->and(File::isDirectory($byAttr.'/7100000003'))->toBeTrue()
        ->and(File::isDirectory($byAttr.'/7100000002'))->toBeFalse();

    $this->artisan('globas:fixtures', [
        '--attr' => ['management'],
        '--opf' => 'ooo',
        '--data' => $data,
        '--out' => $byBoth,
    ])->assertExitCode(0);

    expect(File::exists($byBoth.'/search.json'))->toBeTrue()
        ->and(sentTimes('SearchCompany'))->toBe(3);

    File::deleteDirectory($byAttr);
    File::deleteDirectory($byBoth);
    File::delete($data);
});

it('--attr=access находит запись с ограниченным доступом', function () {
    $data = fixtureDataFile([
        fixtureCompany('7200000001', 'ooo', ['access' => 'restricted']),
        fixtureCompany('7200000002', 'ooo'),
    ]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    fakeGlobas();

    $this->artisan('globas:fixtures', ['--attr' => ['access'], '--data' => $data, '--out' => $out])
        ->assertExitCode(0);

    expect(File::exists($out.'/search.json'))->toBeTrue();

    // С другим ОПФ та же запись не подходит — выборка склеивается по «И».
    $this->artisan('globas:fixtures', [
        '--attr' => ['access'],
        '--opf' => 'ao',
        '--data' => $data,
        '--out' => $out.'-ao',
    ])->assertExitCode(1);

    File::deleteDirectory($out);
    File::deleteDirectory($out.'-ao');
    File::delete($data);
});

it('пустая секция не обрывает выгрузку остальных', function () {
    $data = fixtureDataFile([fixtureCompany('7100000003', 'ooo')]);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*BasicInformation*' => Http::response(['commentRu' => 'нет данных']),
        '*CompanyInformation/*' => Http::response(['data' => ['ok' => true]]),
    ]);

    $this->artisan('globas:fixtures', ['--inn' => ['7100000003'], '--data' => $data, '--out' => $out])
        ->assertExitCode(0);

    expect(File::exists($out.'/search.json'))->toBeTrue()
        ->and(File::exists($out.'/basic_information.json'))->toBeFalse()
        ->and(File::exists($out.'/management.json'))->toBeTrue();

    File::deleteDirectory($out);
    File::delete($data);
});
