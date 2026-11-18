<?php

declare(strict_types=1);

namespace Anzims\Globas\Console;

use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Support\Values;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Снимает ответы API в JSON-фикстуры. Запускает человек: нужен боевой ключ
 * и сеть до Глобас, поэтому в тестах команда не вызывается (там Http::fake).
 */
final class FixturesCommand extends Command
{
    protected $signature = 'globas:fixtures
        {--inn= : ИНН или ОГРН}
        {--all : обойти все номера из локального файла}
        {--type=tax : tax|reg}
        {--out= : каталог для фикстур (по умолчанию tests/Fixtures)}
        {--data= : файл со списком тестовых номеров (по умолчанию .test-data.local.php)}';

    protected $description = 'Снимает ответы Глобас в JSON-фикстуры для тестов';

    /**
     * Секции, которые команда снимает по companyId.
     *
     * @var array<string, Endpoint>
     */
    private const SECTIONS = [
        'basic_information' => Endpoint::BasicInformation,
        'addresses' => Endpoint::AddressesByCredinform,
        'activities' => Endpoint::Activities,
        'management' => Endpoint::ManagementByUnifiedStateRegister,
        'employees' => Endpoint::NumberOfEmployees,
        'capital_history' => Endpoint::ShareCapitalHistory,
    ];

    public function handle(GlobasClient $client): int
    {
        $numbers = $this->numbers();

        if ($numbers === null) {
            return self::FAILURE;
        }

        $type = RegistrationNumberType::tryFrom((string) $this->option('type')) ?? RegistrationNumberType::Tax;
        $out = (string) ($this->option('out') ?: base_path('tests/Fixtures'));
        $perNumber = count($numbers) > 1;

        $ok = true;

        foreach ($numbers as $number) {
            $ok = $this->capture($client, $number, $type, $perNumber ? $out.'/'.$number : $out) && $ok;
        }

        $this->info('Фикстуры: '.$out);

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Номера: из --inn, иначе из локального файла (--all — все, без него первый).
     *
     * @return list<string>|null
     */
    private function numbers(): ?array
    {
        $number = trim((string) $this->option('inn'));

        if ($number !== '') {
            return [$number];
        }

        $path = (string) ($this->option('data') ?: dirname(__DIR__, 2).'/.test-data.local.php');

        if (! is_file($path)) {
            $this->error('Нет --inn и не найден файл с тестовыми номерами: '.$path);
            $this->line('Создайте .test-data.local.php в корне пакета (он в .gitignore) или укажите --inn=…');

            return null;
        }

        $data = require $path;
        $numbers = [];

        if (is_array($data)) {
            foreach ($data as $value) {
                if (is_string($value) && trim($value) !== '') {
                    $numbers[] = trim($value);
                }
            }
        }

        $numbers = array_values(array_unique($numbers));

        if ($numbers === []) {
            $this->error('Файл с тестовыми номерами пуст: '.$path);

            return null;
        }

        return (bool) $this->option('all') ? $numbers : [$numbers[0]];
    }

    private function capture(GlobasClient $client, string $number, RegistrationNumberType $type, string $out): bool
    {
        $search = $client->raw(Endpoint::SearchCompany, [
            'language' => (string) config('globas.defaults.language', 'Russian'),
            'SearchCompanyParameters' => [
                'country' => (string) config('globas.defaults.country', 'Russia'),
                'registrationNumber' => $type === RegistrationNumberType::Reg ? $number : null,
                'taxNumber' => $type === RegistrationNumberType::Tax ? $number : null,
                'includeAddedKindOfActivity' => false,
            ],
        ]);

        $this->write($out.'/search.json', $search);

        $companyId = Values::str(Values::rows($search['companyDataList'] ?? null)[0]['companyId'] ?? null);

        if ($companyId === null) {
            $this->error('Компания не найдена: '.$number);

            return false;
        }

        $this->info($number.': companyId '.$companyId);

        foreach (self::SECTIONS as $name => $endpoint) {
            $data = $client->raw($endpoint, [
                'companyId' => $companyId,
                'language' => (string) config('globas.defaults.language', 'Russian'),
                'country' => (string) config('globas.defaults.country', 'Russia'),
            ]);

            $this->write($out.'/'.$name.'.json', $data);
            $this->line('  '.$name.'.json');
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function write(string $path, array $data): void
    {
        File::ensureDirectoryExists(dirname($path));

        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);
    }
}
