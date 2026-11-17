<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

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

it('без --inn команда падает с ошибкой', function () {
    Http::fake();

    $this->artisan('globas:fixtures')->assertExitCode(1);
});

it('сообщает, если компания не найдена', function () {
    Http::fake(tokenResponse() + [
        '*SearchCompany*' => Http::response(['companyDataList' => []]),
    ]);

    $this->artisan('globas:fixtures', ['--inn' => '9999999999'])->assertExitCode(1);
});
