<?php

declare(strict_types=1);

namespace Anzims\Globas\Console;

use Illuminate\Console\Command;

/**
 * Диагностика конфигурации: что реально подключено и откуда берётся шаблон.
 */
final class DoctorCommand extends Command
{
    protected $signature = 'globas:doctor';

    protected $description = 'Показывает действующую конфигурацию Глобас';

    public function handle(): int
    {
        $template = trim((string) config('globas.defaults.criteria_template', ''));
        $fromEnv = getenv('GLOBAS_CRITERIA_TEMPLATE');
        $source = is_string($fromEnv) && trim($fromEnv) !== ''
            ? 'env GLOBAS_CRITERIA_TEMPLATE'
            : 'config globas.defaults.criteria_template';

        $user = (string) config('globas.auth.user', '');
        $password = (string) config('globas.auth.password', '');
        $proxy = config('globas.http.proxy');
        $store = config('globas.cache.store');

        $this->table(['Параметр', 'Значение'], [
            ['base_url', (string) config('globas.base_url', '')],
            ['api_version', (string) config('globas.api_version', '')],
            ['учётные данные', $user !== '' && $password !== '' ? 'заданы' : 'НЕ ЗАДАНЫ (GLOBAS_USER/GLOBAS_PASSWORD)'],
            ['proxy', is_string($proxy) && $proxy !== '' ? 'задан' : 'не задан'],
            ['cache store', is_string($store) && $store !== '' ? $store : 'по умолчанию'],
            ['token_ttl, сек', (string) config('globas.cache.token_ttl', '')],
            ['criteria template', $template !== '' ? $template : 'НЕ ЗАДАН'],
            ['источник шаблона', $source],
        ]);

        if ($template === '') {
            $this->warn('Задайте GLOBAS_CRITERIA_TEMPLATE в .env или globas.defaults.criteria_template в конфиге.');

            return self::FAILURE;
        }

        $this->line('Свои шаблоны отчётов и их ID: https://globas.credinform.ru/ru-RU/settings/reports');

        return self::SUCCESS;
    }
}
