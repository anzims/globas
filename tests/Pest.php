<?php

declare(strict_types=1);

use Anzims\Globas\Tests\TestCase;
use Illuminate\Support\Facades\Http;

uses(TestCase::class)->in(__DIR__);

/**
 * Ответ на выдачу токена.
 *
 * @return array<string, mixed>
 */
function tokenResponse(string $token = 'token-1'): array
{
    return ['*api/Authorization/GetAccessKey*' => Http::response(['accessKey' => $token])];
}

/**
 * Успешный поиск компании.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function companyRow(string $companyId = 'company-guid', array $overrides = []): array
{
    return array_merge([
        'companyId' => $companyId,
        'companyName' => 'ООО «Ромашка»',
        'captionName' => 'Ромашка',
        'legalForm' => 'ООО',
        'taxNumber' => '7100000000',
        'registrationNumber' => '1027400000000',
        'taxRegistrationReasonCode' => '740001001',
        'statisticalNumber' => '12345678',
    ], $overrides);
}

/**
 * Ответ CriteriaReport: нагрузка в корне под ключом criteriaReportFullInfo.
 *
 * @param  array<string, mixed>  $data
 */
function criteriaResponse(array $data): mixed
{
    return Http::response(['criteriaReportFullInfo' => $data]);
}

/**
 * @param  array<string, mixed>  $data
 */
function dataResponse(array $data): mixed
{
    return Http::response(['data' => $data]);
}

/**
 * Сколько раз был запрошен путь.
 */
function sentTimes(string $urlPart): int
{
    return collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), $urlPart))
        ->count();
}
