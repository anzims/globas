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
        {--type=tax : tax|reg}
        {--out= : каталог для фикстур (по умолчанию tests/Fixtures)}';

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
        $number = (string) $this->option('inn');

        if ($number === '') {
            $this->error('Укажите --inn.');

            return self::FAILURE;
        }

        $type = RegistrationNumberType::tryFrom((string) $this->option('type')) ?? RegistrationNumberType::Tax;
        $out = (string) ($this->option('out') ?: base_path('tests/Fixtures'));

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

            return self::FAILURE;
        }

        $this->info('companyId: '.$companyId);

        foreach (self::SECTIONS as $name => $endpoint) {
            $data = $client->raw($endpoint, [
                'companyId' => $companyId,
                'language' => (string) config('globas.defaults.language', 'Russian'),
                'country' => (string) config('globas.defaults.country', 'Russia'),
            ]);

            $this->write($out.'/'.$name.'.json', $data);
            $this->line('  '.$name.'.json');
        }

        $this->info('Фикстуры: '.$out);

        return self::SUCCESS;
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
