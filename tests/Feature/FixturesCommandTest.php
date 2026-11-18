<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Временный файл со списком номеров: в CI локального .test-data.local.php нет.
 *
 * @param  list<string>  $numbers
 */
function fixtureDataFile(array $numbers): string
{
    $path = tempnam(sys_get_temp_dir(), 'globas-data-');

    file_put_contents($path, "<?php\n\ndeclare(strict_types=1);\n\nreturn ".var_export($numbers, true).";\n");

    return $path;
}

it('снимает ответы API в JSON-фикстуры', function () {
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/*' => Http::response(['data' => ['ok' => true]]),
    ]);

    $this->artisan('globas:fixtures', ['--inn' => '7100000000', '--out' => $out])
        ->assertExitCode(0);

    expect(File::exists($out.'/search.json'))->toBeTrue()
        ->and(File::exists($out.'/management.json'))->toBeTrue()
        ->and(json_decode((string) File::get($out.'/management.json'), true))->toBe(['ok' => true]);

    File::deleteDirectory($out);
});

it('без --inn и без локального файла падает с подсказкой', function () {
    Http::fake();

    $this->artisan('globas:fixtures', ['--data' => sys_get_temp_dir().'/no-such-globas-data.php'])
        ->assertExitCode(1);
});

it('берёт первый номер из файла, если не указан --all', function () {
    $data = fixtureDataFile(['7100000001', '7100000002']);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/*' => Http::response(['data' => ['ok' => true]]),
    ]);

    $this->artisan('globas:fixtures', ['--data' => $data, '--out' => $out])->assertExitCode(0);

    expect(File::exists($out.'/search.json'))->toBeTrue()
        ->and(File::isDirectory($out.'/7100000002'))->toBeFalse();

    File::deleteDirectory($out);
    File::delete($data);
});

it('обходит все номера файла с --all', function () {
    $data = fixtureDataFile(['7100000001', '7100000002']);
    $out = sys_get_temp_dir().'/globas-fixtures-'.uniqid();

    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => [companyRow()]]),
        '*CompanyInformation/*' => Http::response(['data' => ['ok' => true]]),
    ]);

    $this->artisan('globas:fixtures', ['--data' => $data, '--all' => true, '--out' => $out])->assertExitCode(0);

    expect(File::exists($out.'/7100000001/search.json'))->toBeTrue()
        ->and(File::exists($out.'/7100000002/search.json'))->toBeTrue();

    File::deleteDirectory($out);
    File::delete($data);
});

it('сообщает, если компания не найдена', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => []]),
    ]);

    $this->artisan('globas:fixtures', ['--inn' => '9999999999'])->assertExitCode(1);
});
