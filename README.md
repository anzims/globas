# Globas

> **Пакет в разработке.** Это далеко не релиз: API, конфигурация и шаблоны
> могут меняться без предупреждения, часть блоков ещё не реализована.
> Использовать в продакшене пока рано.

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

Все блоки карточки включаются и выключаются в `config('globas.blocks.enabled')`.
Служебные компоненты `globas.subscription`, `globas.tariff-period` и `globas.orders`
в этот список не входят: они показывают состояние учётной записи — подписку, остаток
объектов, тарифный период и заказы, — а не данные компании, и выводятся только на
служебной странице пакета (`globas.service-page`). Подписку нельзя случайно
включить в карточке: её больше нет в `blocks.enabled`.

`globas.subscription` запрашивает `Subscription/GetInfo` только по кнопке: этот
эндпоинт расходует остаток объектов подписки. `Subscription/GetInfo` и
`Subscription/GetCompaniesTariffPeriod` принимают только GET — POST на них не проходит.

## Служебная страница аккаунта

Страница состояния учётной записи живёт в пакете: компонент `globas.service-page`
показывает подписку, тарифный период, заказы и сроки токена (сам токен не
выводится). Приложение оставляет только маршрут:

```php
Route::livewire('globas-service', \Anzims\Globas\Livewire\ServicePage::class)
    ->middleware(['auth', 'verified'])
    ->name('globas.service');
```

Layout берётся из конфига — пакет не знает об оформлении приложения:

```dotenv
GLOBAS_SERVICE_LAYOUT=layouts.app
```

`config('globas.service_page.layout')` по умолчанию `layouts.app`. Ссылка на
тестовую страницу показывается, только если приложение зарегистрировало маршрут
`globas.test`.

```blade
<x-globas::board>
    <livewire:globas.company-card :inn="$inn" />
    <livewire:globas.founders :inn="$inn" />
    <livewire:globas.balance :inn="$inn" />
    <livewire:globas.arbitrage :inn="$inn" />
    <livewire:globas.enforcement :inn="$inn" />
    <livewire:globas.recommended-lists :inn="$inn" />
    <livewire:globas.lizing :inn="$inn" />
    <livewire:globas.criteria-report :inn="$inn" />
    <livewire:globas.suspended-accounts :inn="$inn" />
    <livewire:globas.licenses :inn="$inn" />
    <livewire:globas.tax-regime :inn="$inn" />
    <livewire:globas.bankruptcy :inn="$inn" />
    <livewire:globas.affiliated :inn="$inn" />
</x-globas::board>
```

## Блоки приоритета 1

Четыре блока карточки контрагента, у каждого — компактный и карточный вид:

- `globas.licenses` — `CompanyInformation/Licenses`. По умолчанию API отдаёт только
  действующие лицензии; запрос идёт с `limit: 500`. У бессрочных лицензий нет
  ключа `endDate`, `licenseAreaList` и `issuingAuthority` могут отсутствовать.
  Нет ключа `data` — состояние «данных нет», пустой `licenseList` — «лицензий нет».
- `globas.tax-regime` — `CompanyInformation/FederalTaxServiceOpenData`. На главной
  только строка режима: берётся срез `specialTaxRegimeList` с максимальной
  `dataDate`, имена склеиваются через « + », дата показывается рядом. Отсутствие
  спецрежима — «ОСНО (по данным ФНС)»: отдельного признака в ответе нет.
- `globas.bankruptcy` — `CompanyInformation/NotificationsBankruptcy`. Запрос всегда
  ограничен `sideGroups: ["Debtor"]`: без этого API отдаёт сообщения, где компания
  кредитор или участник торгов. Второй канал — «Коммерсантъ»
  (`NotificationsBankruptcyKommersant`, `notificationTypes: null` — все события) —
  отдельная вкладка, грузится по действию пользователя и кэшируется отдельной
  секцией. Ни суда, ни номера дела, ни ссылки в ответе нет.
- `globas.affiliated` — `CompanyInformation/AffiliatedCompanies`. `affiliationTypes`
  передаётся всегда: `null` возвращает 200 и пустоту. Пагинации нет, ответ доходит
  до 1,8 МБ, поэтому блок показывает сводку и первые 10 записей каждой группы,
  а нулевую и пустую долю (`contributionPercent`) не выводит.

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

Тестовые записи хранятся локально в `.test-data.local.php` в корне пакета (файл в
`.gitignore`). Одна запись — один контрагент, `attributes` расширяются без изменения
схемы (сейчас `opf`, дальше — `resident`, `ak` и т. п.):

```php
return ['companies' => [
    ['inn' => '…', 'name' => 'ООО "…"', 'attributes' => ['opf' => 'ooo']],
]];
```

Выборка: без аргументов — список записей, разные опции складываются по И, внутри
опции — по ИЛИ.

```bash
php artisan globas:fixtures              # что есть в локальном файле
php artisan globas:fixtures --all        # все записи
php artisan globas:fixtures --inn=…      # по номеру (можно повторять)
php artisan globas:fixtures --opf=ooo    # по attributes.opf
php artisan globas:fixtures --attr=ak    # по признаку (можно повторять)
```

Запись с `opf=ooo` и `ak=true` попадёт и в `--opf=ooo`, и в `--attr=ak`.

## Стили

```css
@import '../../vendor/anzims/globas/resources/css/globas.css';
@source  '../../vendor/anzims/globas/resources/views';
@source  '../../vendor/anzims/globas/src';
```

`@source` обязательны: Tailwind 4 без них молча не соберёт классы из шаблонов пакета.

## Расширения

`anzims/globas-pro` пока только планируется к разработке: он добавит сверки
с внутренними БД, комментарии, справочник ОПФ из БД и экспорт. Контракты
расширения в ядре уже есть, чтобы платный пакет не пришлось встраивать в ядро:
`LegalFormProvider`,
`CompanyNameNormalizer`, `PersonFlagsProvider`, `CriteriaCommentBuilder`,
`OrderPolicy`, `SectionRegistry`.

## Лицензия

MIT. См. [LICENSE](LICENSE).

## Бродкаст (опционально)

Пакет не требует broadcasting и не регистрирует каналы: блоки грузятся лениво
(`wire:init`) и кэшируются, поэтому работают без Reverb. Если приложение
настроит Reverb, в будущем можно публиковать события обновления секций —
идентификатор компании для этого не нужен, событие адресуется странице/компании
на стороне приложения.
