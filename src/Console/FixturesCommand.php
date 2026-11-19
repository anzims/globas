<?php

declare(strict_types=1);

namespace Anzims\Globas\Console;

use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Enums\Endpoint;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\Support\Values;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Снимает ответы API в JSON-фикстуры. Запускает человек: нужен боевой ключ
 * и сеть до Глобас, поэтому в тестах работают на временном файле и Http::fake.
 *
 * Записи берутся из локального файла (в .gitignore): одна запись — один
 * контрагент, признаков у неё может быть сколько угодно.
 */
final class FixturesCommand extends Command
{
    protected $signature = 'globas:fixtures
        {--inn=* : ИНН или ОГРН (можно повторять)}
        {--opf= : ОПФ из attributes.opf (ooo, ao, ip, …)}
        {--attr=* : признак из attributes (можно повторять)}
        {--all : все записи файла}
        {--type=tax : tax|reg}
        {--out= : каталог для фикстур (по умолчанию tests/Fixtures)}
        {--data= : файл с тестовыми данными (по умолчанию .test-data.local.php)}';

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
        'management_archive' => Endpoint::ManagementByCredinform,
        'founders' => Endpoint::ShareholdersByCredinform,
        'employees' => Endpoint::NumberOfEmployees,
        'capital_history' => Endpoint::ShareCapitalHistory,
    ];

    private string $dataPath = '';

    public function handle(GlobasClient $client): int
    {
        $records = $this->records();

        if ($records === null) {
            return self::FAILURE;
        }

        if (! $this->hasSelection()) {
            $this->listRecords($records);

            return self::SUCCESS;
        }

        $selected = array_values(array_filter($records, fn (array $record): bool => $this->matches($record)));

        if ($selected === []) {
            $this->error('Под заданные условия не подошла ни одна запись.');
            $this->line('Список доступных: globas:fixtures (без аргументов).');

            return self::FAILURE;
        }

        $type = RegistrationNumberType::tryFrom((string) $this->option('type')) ?? RegistrationNumberType::Tax;
        $out = (string) ($this->option('out') ?: base_path('tests/Fixtures'));
        $perNumber = count($selected) > 1;

        $ok = true;

        foreach ($selected as $record) {
            $target = $perNumber ? $out.'/'.$record['inn'] : $out;
            $ok = $this->capture($client, $record['inn'], $type, $target) && $ok;
        }

        $this->info('Фикстуры: '.$out);

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Записи из локального файла.
     *
     * @return list<array{inn: string, name: string, attributes: array<string, mixed>}>|null
     */
    private function records(): ?array
    {
        $this->dataPath = (string) ($this->option('data') ?: dirname(__DIR__, 2).'/.test-data.local.php');

        if (! is_file($this->dataPath)) {
            $this->error('Не найден файл с тестовыми данными: '.$this->dataPath);
            $this->line('Создайте .test-data.local.php в корне пакета (он в .gitignore) или укажите --data=…');

            return null;
        }

        $data = require $this->dataPath;
        $rows = is_array($data) && is_array($data['companies'] ?? null) ? $data['companies'] : [];

        $records = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $inn = Values::str($row['inn'] ?? null);

            if ($inn === null) {
                continue;
            }

            $attributes = is_array($row['attributes'] ?? null) ? $row['attributes'] : [];

            $records[] = [
                'inn' => $inn,
                'name' => Values::str($row['name'] ?? null) ?? '',
                'attributes' => $attributes,
            ];
        }

        if ($records === []) {
            $this->error('В файле нет записей companies: '.$this->dataPath);

            return null;
        }

        return $records;
    }

    private function hasSelection(): bool
    {
        return $this->inns() !== [] || $this->opf() !== null || $this->attrs() !== [] || (bool) $this->option('all');
    }

    /**
     * Опции складываются по И, внутри опции — по ИЛИ.
     *
     * @param  array{inn: string, name: string, attributes: array<string, mixed>}  $record
     */
    private function matches(array $record): bool
    {
        $inns = $this->inns();

        if ($inns !== [] && ! in_array($record['inn'], $inns, true)) {
            return false;
        }

        $opf = $this->opf();

        if ($opf !== null && Values::str($record['attributes']['opf'] ?? null) !== $opf) {
            return false;
        }

        $attrs = $this->attrs();

        if ($attrs !== []) {
            $matched = false;

            foreach ($attrs as $attr) {
                if (! empty($record['attributes'][$attr])) {
                    $matched = true;

                    break;
                }
            }

            if (! $matched) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<array{inn: string, name: string, attributes: array<string, mixed>}>  $records
     */
    private function listRecords(array $records): void
    {
        $this->info('Тестовые записи: '.$this->dataPath);

        $this->table(['ИНН', 'Название', 'ОПФ'], array_map(
            fn (array $record): array => [
                $record['inn'],
                $record['name'] !== '' ? $record['name'] : '—',
                Values::str($record['attributes']['opf'] ?? null) ?? '—',
            ],
            $records,
        ));

        $this->line('Выборка: --inn=… (можно повторять), --opf=…, --attr=… (можно повторять), --all.');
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
            try {
                $data = $client->raw($endpoint, [
                    'companyId' => $companyId,
                    'language' => (string) config('globas.defaults.language', 'Russian'),
                    'country' => (string) config('globas.defaults.country', 'Russia'),
                ]);
            } catch (GlobasException $e) {
                // Одна упавшая секция не обрывает выгрузку остальных.
                $this->warn('  '.$name.': '.$e->getMessage());

                continue;
            }

            if ($data === []) {
                $this->warn('  '.$name.': пустая секция, файл не создан');

                continue;
            }

            $this->write($out.'/'.$name.'.json', $data);
            $this->line('  '.$name.'.json');
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function inns(): array
    {
        $values = (array) $this->option('inn');
        $inns = [];

        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                $inns[] = trim($value);
            }
        }

        return array_values(array_unique($inns));
    }

    private function opf(): ?string
    {
        $opf = $this->option('opf');

        return is_string($opf) && trim($opf) !== '' ? trim($opf) : null;
    }

    /**
     * @return list<string>
     */
    private function attrs(): array
    {
        $attrs = [];

        foreach ((array) $this->option('attr') as $value) {
            if (is_string($value) && trim($value) !== '') {
                $attrs[] = trim($value);
            }
        }

        return array_values(array_unique($attrs));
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
