<?php

declare(strict_types=1);

namespace Anzims\Globas;

use Anzims\Globas\Cache\CacheKeyFactory;
use Anzims\Globas\Cache\CachingGlobasClient;
use Anzims\Globas\Cache\SectionCache;
use Anzims\Globas\Client\CachedAccessTokenProvider;
use Anzims\Globas\Client\HttpClientSettings;
use Anzims\Globas\Client\HttpGlobasClient;
use Anzims\Globas\Client\RequestThrottle;
use Anzims\Globas\Console\DoctorCommand;
use Anzims\Globas\Console\FixturesCommand;
use Anzims\Globas\Console\WarmCommand;
use Anzims\Globas\Contracts\AccessTokenProvider;
use Anzims\Globas\Contracts\CompanyNameNormalizer;
use Anzims\Globas\Contracts\GlobasClient;
use Anzims\Globas\Contracts\LegalFormProvider;
use Anzims\Globas\Contracts\LinkResolver;
use Anzims\Globas\Livewire\ActivitiesBlock;
use Anzims\Globas\Livewire\AddressesBlock;
use Anzims\Globas\Livewire\AffiliatedCompaniesBlock;
use Anzims\Globas\Livewire\ArbitrageBlock;
use Anzims\Globas\Livewire\BalanceBlock;
use Anzims\Globas\Livewire\BankruptcyBlock;
use Anzims\Globas\Livewire\CapitalBlock;
use Anzims\Globas\Livewire\CompanyCardBlock;
use Anzims\Globas\Livewire\CriteriaReportBlock;
use Anzims\Globas\Livewire\EmployeesBlock;
use Anzims\Globas\Livewire\EnforcementBlock;
use Anzims\Globas\Livewire\FoundersBlock;
use Anzims\Globas\Livewire\LeasingBlock;
use Anzims\Globas\Livewire\LicensesBlock;
use Anzims\Globas\Livewire\ManagementBlock;
use Anzims\Globas\Livewire\OrdersBlock;
use Anzims\Globas\Livewire\RecommendedListsBlock;
use Anzims\Globas\Livewire\ServicePage;
use Anzims\Globas\Livewire\SroBlock;
use Anzims\Globas\Livewire\SubscriptionBlock;
use Anzims\Globas\Livewire\SuspendedAccountsBlock;
use Anzims\Globas\Livewire\TariffPeriodBlock;
use Anzims\Globas\Livewire\TaxRegimeBlock;
use Anzims\Globas\Sections\CompanyResolver;
use Anzims\Globas\Support\ConfiguredLinkResolver;
use Anzims\Globas\Support\LegalForms;
use Anzims\Globas\Support\LegalFormsNormalizer;
use Anzims\Globas\Support\NullLegalFormProvider;
use Anzims\Globas\Support\NullLinkResolver;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Psr\Log\LoggerInterface;

/**
 * Точка входа пакета.
 *
 * Регистрирует:
 *  - конфиг `globas` (публикуется тегом globas-config);
 *  - вьюхи под неймспейсом из `globas.views.prefix` (по умолчанию `globas`);
 *  - анонимные Blade-компоненты `<x-globas::…>`;
 *  - переводы под неймспейсом `globas`;
 *  - Livewire-блоки — поимённо, без угадывания неймспейсов;
 *  - привязки клиента, токена, кэша и расширяемых контрактов.
 */
final class GlobasServiceProvider extends ServiceProvider
{
    /**
     * Livewire-блоки пакета: имя компонента => класс.
     *
     * Регистрация поимённая, чтобы имя не зависело от структуры каталогов.
     *
     * @var array<string, class-string>
     */
    private const LIVEWIRE_COMPONENTS = [
        'globas.company-card' => CompanyCardBlock::class,
        'globas.addresses' => AddressesBlock::class,
        'globas.activities' => ActivitiesBlock::class,
        'globas.capital' => CapitalBlock::class,
        'globas.management' => ManagementBlock::class,
        'globas.employees' => EmployeesBlock::class,
        'globas.founders' => FoundersBlock::class,
        'globas.balance' => BalanceBlock::class,
        'globas.arbitrage' => ArbitrageBlock::class,
        'globas.enforcement' => EnforcementBlock::class,
        'globas.recommended-lists' => RecommendedListsBlock::class,
        'globas.lizing' => LeasingBlock::class,
        'globas.criteria-report' => CriteriaReportBlock::class,
        'globas.suspended-accounts' => SuspendedAccountsBlock::class,
        'globas.sro' => SroBlock::class,
        'globas.licenses' => LicensesBlock::class,
        'globas.tax-regime' => TaxRegimeBlock::class,
        'globas.bankruptcy' => BankruptcyBlock::class,
        'globas.affiliated' => AffiliatedCompaniesBlock::class,
        // Служебные блоки: состояние учётной записи, а не карточка компании.
        'globas.subscription' => SubscriptionBlock::class,
        'globas.tariff-period' => TariffPeriodBlock::class,
        'globas.orders' => OrdersBlock::class,
        'globas.service-page' => ServicePage::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/globas.php', 'globas');

        $this->registerBindings();

        $this->commands([
            DoctorCommand::class,
            FixturesCommand::class,
            WarmCommand::class,
        ]);
    }

    public function boot(): void
    {
        $prefix = (string) config('globas.views.prefix', 'globas');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'globas');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'globas');

        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', $prefix);

        $this->registerLivewireComponents();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/globas.php' => config_path('globas.php'),
            ], 'globas-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/globas'),
            ], 'globas-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/globas'),
            ], 'globas-lang');
        }
    }

    private function registerBindings(): void
    {
        $this->app->singleton(CacheKeyFactory::class, fn (): CacheKeyFactory => new CacheKeyFactory(
            prefix: (string) config('globas.cache.prefix', 'globas:v1'),
            language: $this->defaultLanguage(),
        ));

        $this->app->singleton(HttpClientSettings::class, fn (): HttpClientSettings => HttpClientSettings::fromConfig());

        $this->app->bind(LegalFormProvider::class, NullLegalFormProvider::class);
        $this->app->bind(LinkResolver::class, function (): LinkResolver {
            $template = config('globas.links.company');

            return is_string($template) && trim($template) !== ''
                ? new ConfiguredLinkResolver($template)
                : new NullLinkResolver;
        });

        $this->app->singleton(LegalForms::class, fn (): LegalForms => new LegalForms(
            defaults: (array) require __DIR__.'/../resources/legal-forms.php',
            extra: (array) config('globas.legal_forms.extra', []),
            provider: $this->app->make(LegalFormProvider::class),
        ));

        $this->app->bind(CompanyNameNormalizer::class, LegalFormsNormalizer::class);

        $this->app->singleton(AccessTokenProvider::class, fn (): AccessTokenProvider => new CachedAccessTokenProvider(
            http: $this->app->make(HttpClientFactory::class),
            cache: $this->cacheRepository(),
            settings: $this->app->make(HttpClientSettings::class),
            cacheKey: $this->app->make(CacheKeyFactory::class)->token(),
            baseUrl: (string) config('globas.base_url', 'https://restapi.credinform.ru'),
            apiVersion: (string) config('globas.api_version', '1.9'),
            user: (string) config('globas.auth.user', ''),
            password: (string) config('globas.auth.password', ''),
            ttl: (int) config('globas.cache.token_ttl', 60 * 60 * 24),
        ));

        $this->app->singleton(SectionCache::class, fn (): SectionCache => new SectionCache(
            cache: $this->cacheRepository(),
            keys: $this->app->make(CacheKeyFactory::class),
            swr: (bool) config('globas.cache.swr', true),
            ttl: (array) config('globas.cache.ttl', []),
        ));

        $this->app->singleton(GlobasClient::class, function (): GlobasClient {
            $client = new HttpGlobasClient(
                http: $this->app->make(HttpClientFactory::class),
                tokens: $this->app->make(AccessTokenProvider::class),
                settings: $this->app->make(HttpClientSettings::class),
                baseUrl: (string) config('globas.base_url', 'https://restapi.credinform.ru'),
                apiVersion: (string) config('globas.api_version', '1.9'),
                language: $this->defaultLanguage(),
                country: (string) config('globas.defaults.country', 'Russia'),
                throttle: $this->throttle(),
                logger: $this->app->make(LoggerInterface::class),
            );

            return new CachingGlobasClient($client, $this->app->make(SectionCache::class));
        });

        $this->app->singleton(CompanyResolver::class, function (): CompanyResolver {
            $ttl = (array) config('globas.cache.ttl.company', [60 * 60 * 24, 60 * 60 * 48]);
            $negative = (array) config('globas.cache.ttl.negative', [60 * 60, 60 * 60]);

            return new CompanyResolver(
                client: $this->app->make(GlobasClient::class),
                cache: $this->cacheRepository(),
                keys: $this->app->make(CacheKeyFactory::class),
                language: $this->defaultLanguage(),
                ttl: [(int) ($ttl[0] ?? 60 * 60 * 24), (int) ($ttl[1] ?? 60 * 60 * 48)],
                negativeTtl: (int) ($negative[0] ?? 60 * 60),
            );
        });

        $this->app->singleton(GlobasManager::class, fn (): GlobasManager => new GlobasManager(
            client: $this->app->make(GlobasClient::class),
            resolver: $this->app->make(CompanyResolver::class),
            cache: $this->app->make(SectionCache::class),
        ));
    }

    private function registerLivewireComponents(): void
    {
        foreach (self::LIVEWIRE_COMPONENTS as $name => $class) {
            Livewire::component($name, $class);
        }
    }

    private function defaultLanguage(): string
    {
        return (string) config('globas.defaults.language', 'Russian');
    }

    private function cacheRepository(): CacheRepository
    {
        $store = config('globas.cache.store');

        return $this->app->make(CacheManager::class)
            ->store(is_string($store) && $store !== '' ? $store : null);
    }

    private function throttle(): ?RequestThrottle
    {
        $config = (array) config('globas.http.throttle', []);

        if (! (bool) ($config['enabled'] ?? true)) {
            return null;
        }

        return new RequestThrottle(
            limiter: $this->app->make(RateLimiter::class),
            maxAttempts: (int) ($config['max_attempts'] ?? 60),
            decaySeconds: (int) ($config['decay'] ?? 60),
        );
    }
}
