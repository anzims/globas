# Roadmap

## globas-pro (платно, отдельный пакет)

Сверки с внутренними базами и прикладная логика остаются за пределами ядра:

- сверка физлиц (руководители, учредители) с внутренними БД — `PersonFlagsProvider`;
- дебиторская задолженность и договоры контрагента;
- рекомендуемый комментарий по отчёту критериев и внутренней дебиторке —
  `CriteriaCommentBuilder`;
- справочник ОПФ из Oracle (`LegalFormProvider`), экспорт в Excel, «рекомендованные» сценарии.

Сейчас это не делаем: ядро не знает о БД приложения и остаётся бесплатным.

## Ядро

- `globas:fixtures` и сверка форм JSON на боевом ключе.
- Служебные секции сняты на живом ключе: `Subscription/GetInfo` (тариф, сроки,
  `objectsRemaining`, `companiesMonitoringRemaining`) и `Subscription/GetCompaniesTariffPeriod`
  (плоский `companyIdList` без дат и без аргументов) отвечают только на GET;
  `Order/GetList` — `orderList[]` с `orderType`, `orderStatus`, `orderDate`, `companyId`.
  Блоки `globas.subscription`, `globas.tariff-period`, `globas.orders` — вне
  `blocks.enabled`, для служебной страницы пакета (`globas.service-page`).
- Остальные секции — по мере подтверждения форм ответов.
- Учредители: формы четырёх списков подтверждены на живом ключе
  (`naturalPersonList`, `companyList`, `legalEntityList`, `otherList`).
  Сводные «прочие» — отдельный тип `other`: описание группы, количество и доля,
  без ИНН и нормализации имени; дата доли у ЮЛ — `sharePercentDateAsOf`.
- Исполнительные производства: форма снята на живом ключе
  (`CompanySection/GetCompaniesSections`, `sectionKeyList: [GetEnforcementProceedings]`),
  блок `globas.enforcement`: плашка и сводка по активным делам.
- Участие в СРО: форма снята на живом ключе
  (`CompanySection/GetCompaniesSections`, `sectionKeyList: [GetSRO]`;
  `sroInfo.sroMemberList[]` — `status`, `sroHeadInfo.sroHeadCompany`),
  блок `globas.sro`: перечень СРО по строкам, действующие выше и обычным цветом.
- Лицензии: `CompanyInformation/Licenses`, форма снята на живом ключе
  (`licenseList[]` + `totalCount`; `endDate` отсутствует у бессрочных,
  `licenseAreaList` и `issuingAuthority` могут отсутствовать), блок
  `globas.licenses`: сводка действующих и первые записи.
- Налоговый режим: `CompanyInformation/FederalTaxServiceOpenData`, только срез
  `specialTaxRegimeList` по максимальной `dataDate` (УСН + ПСН, дата), отсутствие
  ключа — ОСНО; блок `globas.tax-regime`. Остальные ряды ФНС сохранены в DTO,
  отдельный блок по годам — позже.
- Банкротство: `CompanyInformation/NotificationsBankruptcy` с обязательным
  `sideGroups: ["Debtor"]`; второй канал — `NotificationsBankruptcyKommersant`
  (`notificationTypes: null` — все события) отдельной вкладкой того же блока
  `globas.bankruptcy`. Статистика `…BankruptcyStatistics` пока не используется.
- Аффилированные: `CompanyInformation/AffiliatedCompanies` с явным
  `affiliationTypes` (без него 200 и пусто), пять групп карточек и причин связи,
  без пагинации; блок `globas.affiliated` — сводка и первые 10 записей группы.

- Правило плашки «Информация о распределении полномочий отсутствует в ЕГРЮЛ» уточняется
  у Credinform: отдельного признака в API нет, сейчас работает эвристика по пустой
  должности у действующей записи (`Support\ManagementNotice`, выключатель
  `globas.blocks.management.no_distribution_notice`).

- Опциональный бродкаст: пакет не требует Reverb, но при его наличии можно
  публиковать события «секция обновилась», чтобы другие вкладки/блоки
  перерисовались без polling. Identity для этого не нужна.
