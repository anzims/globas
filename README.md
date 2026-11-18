# Globas

Клиент API Глобас (Credinform) для Laravel 13 и Livewire 4: типизированный клиент,
кэш по секциям, DTO и Blade-компоненты для показа данных контрагента.

Пакет неофициальный и не аффилирован с Credinform. Для работы нужна действующая
подписка Глобас и собственные учётные данные.

## Требования

- PHP 8.3
- Laravel 13 (через `illuminate/*`), Livewire 4
- `anzims/satura` — ядро оформления (Blade-компоненты, скелетоны, карточки)

## Установка

```bash
composer require anzims/globas
```

Конфиг, шаблоны и переводы публикуются по тегам:

```bash
php artisan vendor:publish --tag=globas-config
php artisan vendor:publish --tag=globas-views
php artisan vendor:publish --tag=globas-lang
```

## Настройка

Учётные данные хранятся только в окружении приложения:

```dotenv
GLOBAS_USER=
GLOBAS_PASSWORD=
GLOBAS_BASE_URL=https://restapi.credinform.ru
GLOBAS_API_VERSION=1.9
GLOBAS_CACHE_STORE=redis
GLOBAS_PROXY=
```

`GLOBAS_CACHE_STORE` лучше направить в Redis: секции читаются на каждый показ
карточки, а дефолтный стор приложения обычно `database`. В тестах используется
стор `array`.

Параметры кэша (два окна: свежесть и допустимая неактуальность) описаны
в `config/globas.php`.

## Использование

```php
use Anzims\Globas\GlobasManager;

$management = app(GlobasManager::class)->management($inn);
$headcount = app(GlobasManager::class)->employees($inn)?->latest?->headcount;
```

В шаблонах — Livewire-блоки (каждый грузится независимо, cache-first):

```blade
<x-globas::board>
    <livewire:globas.company-card :inn="$inn" />
    <livewire:globas.management :inn="$inn" />
    <livewire:globas.employees :inn="$inn" />
</x-globas::board>
```

Или только разметка по готовому DTO, без сети и Livewire:

```blade
<x-globas::employees :section="$employees" />
```

ОПФ из полного названия и расширение правил:

```php
use Anzims\Globas\Support\LegalForms;

$name = app(LegalForms::class)->normalize('Общество с ограниченной ответственностью «Ромашка»');
// $name->shortName === 'ООО «Ромашка»', $name->legalForm === 'ООО'
```

Свои правила добавляются в `config('globas.legal_forms.extra')`, справочник из БД —
через контракт `LegalFormProvider`.

## Фикстуры для тестов

Форму ответов API можно снять один раз боевым ключом и использовать в тестах:

```bash
php artisan globas:fixtures --inn=7700000000 --out=tests/Fixtures
```

## Блоки

Все блоки включаются и выключаются в `config('globas.blocks.enabled')`. Диагностическая
`subscription` выключена по умолчанию: она показывает состояние учётной записи
(`objectsRemaining`, тариф), а не данные компании.

```blade
<x-globas::board>
    <livewire:globas.company-card :inn="$inn" />
    <livewire:globas.founders :inn="$inn" />
    <livewire:globas.balance :inn="$inn" />
    <livewire:globas.arbitrage :inn="$inn" />
    <livewire:globas.recommended-lists :inn="$inn" />
    <livewire:globas.lizing :inn="$inn" />
    <livewire:globas.criteria-report :inn="$inn" />
    <livewire:globas.suspended-accounts :inn="$inn" />
</x-globas::board>
```

## Заказы и прогрев

Блок приостановлений по счетам умеет заказывать справку: `manual` (по умолчанию, только
кнопка), `auto` (job ставится при открытии), `never` (только чтение кэша). Режим
переопределяется на инстансе:

```blade
<livewire:globas.suspended-accounts :inn="$inn" order-mode="auto" />
```

Заказ выполняет `RefreshArrestsJob` в очереди: `WithoutOverlapping`, кулдаун из
`blocks.suspended_accounts.order_cooldown`, опрос статуса — отложенным повтором, без `sleep()`.

Прогрев на компанию (один job, только недостающие секции):

```bash
php artisan globas:warm --inn=7700000000 --sections=basic_information,balance
```

## Тарификация и лимиты

Тарифицируется компания за тарифный период: первый запрос по компании списывается
независимо от объёма (адрес, руководители или всё сразу). Дальнейшие запросы общей
информации по этой компании в том же периоде не списываются — поэтому кэш секций
и число блоков на карточке на стоимость не влияют.

Отдельно тарифицируются только заказы: выписка ЕГРЮЛ и ордер по блокировке счетов ФНС.
Чтение `DecisionsAboutSuspendedBankAccounts` без ордера — обычная общая информация.

Локальный `http.throttle` — защита от шквала параллельных запросов (карточка ставит
десяток блоков сразу) и от лимитов API, а не способ экономии.

Шаблоны отчётов и их ID настраиваются на
https://globas.credinform.ru/ru-RU/settings/reports; системный «Критерии ФНС» задан
по умолчанию и переопределяется через `GLOBAS_CRITERIA_TEMPLATE`.

## Проверка на реальных данных

Формы ответов снимаются один раз боевым ключом и используются в тестах:

```bash
php artisan globas:fixtures --inn=… --out=tests/Fixtures
```

Тестовые ИНН хранятся локально в `.test-data.local.php` в корне пакета. Файл в
`.gitignore` и в репозиторий не попадает; без него команда работает с `--inn`:

```bash
php artisan globas:fixtures              # первый номер из локального файла
php artisan globas:fixtures --all        # все номера из локального файла
php artisan globas:fixtures --inn=…      # конкретный номер
```

## Стили

```css
@import '../../vendor/anzims/globas/resources/css/globas.css';
@source  '../../vendor/anzims/globas/resources/views';
@source  '../../vendor/anzims/globas/src';
```

`@source` обязательны: Tailwind 4 без них молча не соберёт классы из шаблонов пакета.

## Расширения

`anzims/globas-pro` (по подписке) добавляет сверки с внутренними БД, комментарии,
справочник ОПФ из БД и экспорт. Контракты расширения в ядре: `LegalFormProvider`,
`CompanyNameNormalizer`, `PersonFlagsProvider`, `CriteriaCommentBuilder`,
`OrderPolicy`, `SectionRegistry`.

## Лицензия

MIT. См. [LICENSE](LICENSE).
