# Changelog

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), версии по SemVer.
Сырой код до первого релиза — трёхчастная нумерация `0.0.X`; в записях приложения
версия пишется как `v0.0.X`.

## 0.0.4

Прямые эндпоинты исполнительных производств и СРО, блок «Руководитель».

- `CompanyInformation/EnforcementProceedings` и `CompanyInformation/SRO`: блоки
  `globas.enforcement` и `globas.sro` ходят в свои эндпоинты, а не в
  `CompanySection/GetCompaniesSections`; ответ разбирают DTO
  `EnforcementProceedings` и `SroParticipations`.
- Блок «Руководитель»: правило ИП, архив Credinform (`ManagementArchive`,
  `ManagementArchiveRows`), действующий и архивные руководители в обоих видах.

## 0.0.3

Служебная страница аккаунта в пакете.

- Компонент `globas.service-page`: карточки «Состояние» и «Токен», блоки
  подписки, тарифного периода и заказов; layout задаётся
  `config('globas.service_page.layout')`.
- Приложение: маршрут `globas.service` ведёт на класс пакета, каталог
  страницы из `resources/views/pages/` удалён.

## 0.0.2

Блоки приоритета 1.

- `globas.licenses` — `CompanyInformation/Licenses` (первые записи, счётчики).
- `globas.tax-regime` — `CompanyInformation/FederalTaxServiceOpenData`.
- `globas.bankruptcy` — `CompanyInformation/NotificationsBankruptcy` и
  `NotificationsBankruptcyKommersant` (два канала, сводка по годам).
- `globas.affiliated` — `CompanyInformation/AffiliatedCompanies` (группы, причины).
- У каждого блока — свой DTO, секция кэша и оба вида (компактный и карточный).

## 0.0.1

Каркас пакета и слой данных.

- `GlobasServiceProvider`: конфиг, вьюхи, анонимные Blade-компоненты, переводы, публикация,
  привязки клиента, токена, кэша и расширяемых контрактов.
- Контракт конфига `config/globas.php`: подключение, HTTP и троттлинг, кэш, блоки, ОПФ.
- Токен: кэш с детерминированным TTL и локом, сброс на 401 и ровно один повтор.
- Клиент: ретраи только на соединение, 429 и 5xx; заказ справки без ретрая;
  типизированные исключения; 403 — запрет доступа, а не протухший токен.
- Кэш секций: ключи с дискриминатором и языком, `peek()` без callback, SWR через
  `Cache::flexible`, короткий negative cache для «нет данных».
- `CompanyResolver`: ИНН/ОГРН → `companyId` с кэшем; пустой список — `notFound`, а не исключение.
- DTO шести секций: basic information, адреса, деятельность, руководство, ССЧ, уставный капитал.
- `GlobasManager` — фасад данных; `Support\LegalForms` с бесплатным набором правил ОПФ,
  расширением из конфига и контрактом `LegalFormProvider`.
- Livewire-блоки `company-card`, `management`, `employees` на трейте `LoadsSection`:
  cache-first в `mount()`, скелетон и `wire:init="load"`, DTO в `#[Computed]` (в snapshot только скаляры).
- Презентационные Blade-компоненты `<x-globas::…>` по DTO и `<x-globas::board>` — раскладка без загрузки.
- Команда `globas:fixtures` — снимает ответы API в `tests/Fixtures` (запускает человек).
- Блоки остальных секций: учредители, отчётность, арбитраж, рекомендованные списки,
  лизинг (полный текст — по действию пользователя, HTML через санитайзер), критерии ФНС,
  приостановления по счетам (только чтение), подписка.
- Служебные секции — подписка, тарифный период, заказы — вне `config('globas.blocks.enabled')`:
  это состояние учётной записи, а не данные компании. `Subscription/GetInfo` и
  `Subscription/GetCompaniesTariffPeriod` принимают только GET; DTO `SubscriptionInfo`,
  `TariffPeriod`, `Orders`, `TokenInfo`; компоненты `globas.subscription`,
  `globas.tariff-period`, `globas.orders` — для служебной страницы приложения.
  Подписка запрашивается только по кнопке: `GetInfo` расходует `objectsRemaining`.
- Расчёты отчётности (коды 2110/2400/1150, ранги млн/млрд) — в `Support\Metrics` и `Support\RankedNumber`.
- Заказ справки о приостановлении счетов: `order_mode` блока (`manual` по умолчанию, `auto`, `never`)
  с оверрайдом на инстансе; примитивы `createArrestsOrder`, `orders`, `orderStatus`;
  400 `commentRu` возвращается как `ArrestsOrderResult`, а не исключение.
- `RefreshArrestsJob`: очередь, `WithoutOverlapping` на компанию, кулдаун из конфига,
  опрос статуса отложенным повтором — без `sleep()` в веб-запросе.
- `WarmCompanyDataJob` и `globas:warm`: греют только запрошенные секции, пропускают
  уже закэшированные, один job на компанию.
- Модель тарификации описана в конфиге и README: компания тарифицируется раз за период,
  отдельно — только заказы; allowlist больше не подаётся как экономия.
- `token_ttl` = 24 ч (срок жизни токена Глобас); TTL кэша записаны выражениями
  `60 * 60 * X`; шаблон «Критерии ФНС» — системный, переопределяется
  `GLOBAS_CRITERIA_TEMPLATE`.
- Тесты Pest + Testbench на фикстурах (`Http::fake`), PHPStan level 6, Pint.
