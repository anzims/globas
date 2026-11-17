# Changelog

Формат — [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), версии по SemVer.

## 0.1.0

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
- Тесты Pest + Testbench на фикстурах (`Http::fake`), PHPStan level 6, Pint.
