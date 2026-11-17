<?php

declare(strict_types=1);

namespace Anzims\Globas\Console;

use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Jobs\WarmCompanyDataJob;
use Illuminate\Console\Command;

final class WarmCommand extends Command
{
    protected $signature = 'globas:warm
        {--inn= : ИНН или ОГРН}
        {--type=tax : tax|reg}
        {--sections= : список секций через запятую (по умолчанию все)}';

    protected $description = 'Ставит прогрев секций компании в очередь';

    public function handle(): int
    {
        $number = (string) $this->option('inn');

        if ($number === '') {
            $this->error('Укажите --inn.');

            return self::FAILURE;
        }

        $type = RegistrationNumberType::tryFrom((string) $this->option('type')) ?? RegistrationNumberType::Tax;
        $sections = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('sections')))));

        WarmCompanyDataJob::dispatch($number, $type->value, $sections);

        $this->info('Прогрев поставлен в очередь: '.$number.($sections === [] ? ' (все секции)' : ' ('.implode(', ', $sections).')'));

        return self::SUCCESS;
    }
}
