# Историческая аналитика для Yii2 и PostgreSQL

[![Latest Stable Version](https://poser.pugx.org/ktulchu/yii2-temporal-analytics/v/stable)](https://packagist.org/packages/ktulchu/yii2-temporal-analytics) [![Total Downloads](https://poser.pugx.org/ktulchu/yii2-temporal-analytics/downloads)](https://packagist.org/packages/ktulchu/yii2-temporal-analytics) [![License](https://poser.pugx.org/ktulchu/yii2-temporal-analytics/license)](https://packagist.org/packages/ktulchu/yii2-temporal-analytics) [![CI](https://github.com/Ktulchu/analitics/actions/workflows/integration.yml/badge.svg?branch=release%2F1.1)](https://github.com/Ktulchu/analitics/actions/workflows/integration.yml)

[English documentation](README.md) · [История изменений](CHANGELOG.md)

Пакет строит отчёты по историческим интервалам. Для каждой точки времени он считает, сколько уникальных объектов входило в каждую серию. Так можно сравнивать нагрузку и динамику категорий за прошлые периоды, даже если текущее состояние объектов изменилось. Результат возвращается обычным PHP-массивом для JSON, графиков или выгрузок.

## Требования

- PHP 8.x (от 8.0), PDO и `pdo_pgsql`.
- Yii2 ^2.0.49 и Composer 2.
- PostgreSQL 16 или новее. CI покрывает PostgreSQL 16 и PHP 8.0–8.5. Примеры релиза и замеры производительности также выполнены на PostgreSQL 17.12.

## Установка через Composer

Пакет доступен на [Packagist](https://packagist.org/packages/ktulchu/yii2-temporal-analytics). Выполните из корня настроенного приложения Yii2:

```sh
composer require ktulchu/yii2-temporal-analytics
```

Если в корневом проекте ещё не настроены зависимости ресурсов Yii2 и разрешение для плагина Composer, предварительно выполните:

```sh
composer config repositories.asset-packagist composer https://asset-packagist.org
composer config allow-plugins.yiisoft/yii2-composer true
```

## Запуск примеров

Настройте подключение к PostgreSQL в `Yii::$app->db`. Основной API пакета — `DataSource`. Готовые скрипты запускают Yii2 и загружают [синтетические данные](examples/declarative/fixtures.sql) во временные таблицы текущей сессии. Используйте существующую тестовую базу и выполняйте команды из корня приложения.

```sh
export TEST_PG_DSN='pgsql:host=127.0.0.1;port=5432;dbname=analytics_test'
export TEST_PG_USER=postgres
export TEST_PG_PASSWORD='your-test-password'

for example in basic multiple-series status-history alternate-connection; do
  php "vendor/ktulchu/yii2-temporal-analytics/examples/declarative/$example.php"
done
```

При запуске из клона пакета выполните `composer install` и используйте в этих же командах каталог `examples/declarative/`.

### Одна серия

Конфигурацию задаёт приложение. Источник использует алиас таблицы `t`. Поля принимают SQL-строки или `yii\db\Expression`, а `where` — нативные условия Yii2 с привязкой значений. Целочисленный литерал `'1'` задаёт одну серию с названием показателя, в том числе при пустой истории.

```php
use NPlus1\TemporalAnalytics\DataSource;

$source = new DataSource([
    'title' => 'Exclusive contracts',
    'table' => 'example_contracts',
    'fields' => [
        'itemId' => 't.id',
        'lineId' => '1',
        'date_start' => 't.started_on',
        'date_end' => 't.ended_on',
    ],
    'where' => ['t.kind' => 'exclusive'],
]);
$report = $source->getData('2026-01-01', '2026-01-03');
```

[Запускаемый пример](examples/declarative/basic.php) возвращает:

```json
{
  "labels": ["2026-01-01", "2026-01-02", "2026-01-03"],
  "series": [
    {"id": "1", "label": "Exclusive contracts", "data": [0, 1, 2]}
  ]
}
```

### Несколько серий

Карта `lines` задаёт подписи и порядок серий и сохраняет пустые серии. На синтетических данных North возвращает `[0, 1, 1]`, South — `[1, 1, 1]`, West — `[0, 0, 0]`. [Запускаемый пример](examples/declarative/multiple-series.php)

```php
use NPlus1\TemporalAnalytics\DataSource;

$source = new DataSource([
    'title' => 'Contracts by department',
    'table' => 'example_contracts',
    'fields' => [
        'itemId' => 't.id',
        'lineId' => 't.department_id',
        'date_start' => 't.started_on',
        'date_end' => 't.ended_on',
    ],
    'lines' => [10 => 'North', 20 => 'South', 30 => 'West'],
]);
$report = $source->getData('2026-01-01', '2026-01-03', 'day');
```

Если `lines` опущен и `lineId` вычисляется по данным, серии определяются отдельным запросом по всей отфильтрованной истории. Идентификаторы `NULL` пропускаются, остальные сортируются по значению. Если серий не найдено, результат содержит шкалу времени и пустой список серий. Для вычисляемых идентификаторов запрос агрегации также определяет типы колонок запросом, который возвращает ноль строк.

### Сложная история с CTE и оконной функцией

Унаследуйтесь от `DataSource`, чтобы передать свой запрос. В примере CTE использует `LEAD` и связывает каждое событие со следующим событием того же объекта. Из-за включительных границ переход в полночь может попасть в обе серии на срезе этого дня. Синтетический результат — Open `[1, 1, 0]`, Closed `[0, 1, 1]`. [Запускаемый пример](examples/declarative/status-history.php)

```php
use NPlus1\TemporalAnalytics\DataSource;
use yii\db\Expression;
use yii\db\Query;

final class StatusHistory extends DataSource
{
    protected function getHistoryQuery(): Query
    {
        $events = (new Query())->select([
            'item_id', 'status_id', 'changed_at',
            'next_change' => new Expression(
                'LEAD(changed_at) OVER (PARTITION BY item_id ORDER BY changed_at, id)'
            ),
        ])->from('example_status_events');

        return (new Query())->withQuery($events, 'events')->select([
            'itemId' => 'item_id',
            'lineId' => 'status_id',
            'date_start' => 'changed_at',
            'date_end' => 'next_change',
        ])->from('events');
    }

    protected function getLines(Query $history): array
    {
        return [1 => 'Open', 2 => 'Closed'];
    }
}

$source = new StatusHistory(['title' => 'Daily status']);
$report = $source->getData('2026-01-01', '2026-01-03', 'day');
```

### Альтернативное подключение

Передайте существующий `yii\db\Connection` вторым аргументом конструктора. Переменную `$dbConfig` и функцию `loadFixtures()` предоставляет загрузчик примеров. В приложении передайте подключение к базе отчётов и используйте свои таблицы. Пример открывает второе подключение, даже если обе строки DSN указывают на одну тестовую базу. [Запускаемый пример](examples/declarative/alternate-connection.php)

```php
use NPlus1\TemporalAnalytics\DataSource;
use yii\db\Connection;

$reportingDb = new Connection([
    'dsn' => getenv('ALT_TEST_PG_DSN') ?: $dbConfig['dsn'],
    'username' => getenv('ALT_TEST_PG_USER') ?: $dbConfig['username'],
    'password' => getenv('ALT_TEST_PG_PASSWORD') ?: $dbConfig['password'],
]);
loadFixtures($reportingDb);

$config = [
    'title' => 'All contracts',
    'table' => 'example_contracts',
    'fields' => [
        'itemId' => 't.id',
        'lineId' => '1',
        'date_start' => 't.started_on',
        'date_end' => 't.ended_on',
    ],
];
$source = new DataSource($config, $reportingDb);
$report = $source->getData('2026-01-01', '2026-01-03');
```

## Контракт исторической выборки

Запрос должен вернуть четыре поля с указанными именами.

| Поле | Назначение |
| --- | --- |
| `itemId` | Целочисленный или строковый идентификатор объекта для подсчёта уникальных значений. |
| `lineId` | Целочисленный или строковый идентификатор серии. В результате ID серии представлен строкой. |
| `date_start` | Включительная нижняя граница типа PostgreSQL `date`, `timestamp` или `timestamptz`. |
| `date_end` | Включительная верхняя граница тех же типов. `NULL` означает открытый интервал. |

Передавайте значения через привязку параметров Yii. Имена таблиц, выражения полей и соединения задавайте в коде приложения. Префикс `:__ta_` и имена CTE `ta_dates`, `ta_lines`, `ta_history`, `ta_grid` и `ta_bounds` зарезервированы.

## Временная группировка и интервалы

`getData($from, $to, $groupBy)` поддерживает `minute`, `hour`, `day` (по умолчанию), `month` и `quarter`. Входные даты задаются в UTC в формате `YYYY-MM-DD`, `YYYY-MM-DD HH:MM` или `YYYY-MM-DD HH:MM:SS`. Дата без времени означает полночь.

Обе границы запроса округляются вниз до начала соответствующего интервала. Расчёт берёт срез на начало каждого интервала, включая первый и последний. Для диапазона 10:30–11:15 при группировке по часу срезы приходятся на 10:00 и 11:00. Объект, активный только с 10:40 до 10:55, оказывается между ними.

Значения истории типа `date` и `timestamp` без часового пояса трактуются как UTC. Тип `timestamptz` задаёт момент времени, который приводится к UTC. Если источник извлекает бизнес-дату из момента времени, укажите часовой пояс перед приведением к дате. Пересекающиеся строки одного объекта в одной серии считаются один раз. Объект может учитываться в двух сериях, если оба интервала включают точку среза.

## Архитектура и расширение

- `AbstractDataSource` строит сетку «время × серия» и считает `COUNT(DISTINCT itemId)` по совпавшим интервалам. Пустые ячейки дают ноль.
- `DataSource` реализует API конфигурации и возвращает `labels` и `series`. Переопределяйте `getHistoryQuery()` для соединений, CTE и построения интервалов и `getLines()` для собственного справочника серий.
- `DateFilter` проверяет период и детализацию. Схему, авторизацию и подключение к PostgreSQL предоставляет приложение.
- `AnalyticsEngine`, `AnalyticsContext`, `AnalyticsSubjectInterface` и `DataSourceInterface` доступны для существующих интеграций. [Пример прежнего API](examples/OrderSubject.php)

Ограничивайте размер периода и количество серий в приложении. Плотная сетка может создавать много промежуточных совпадений. Если автоопределение серий и подсчёт должны видеть один снимок данных, используйте транзакцию с уровнем Repeatable Read.

## Производительность

PostgreSQL 17.12, 40 000 синтетических исторических интервалов, `work_mem = 4 MB`. Медиана 12 чередующихся замеров после прогрева. Время включает необходимые запросы определения типов и, в соответствующей колонке, автоопределение серий.

| Сценарий | JIT | Заданные серии, мс | Автоопределение серий, мс |
| --- | --- | ---: | ---: |
| 31 день, четыре серии | ON | 137,19 | 141,09 |
| 31 день, четыре серии | OFF | 144,47 | 145,34 |
| 31 день, постоянная серия | ON | 83,34 | — |
| 31 день, постоянная серия | OFF | 87,14 | — |
| 120 дней, четыре серии | ON | 494,31 | 500,38 |
| 120 дней, четыре серии | OFF | 485,39 | 481,87 |

Пакет не меняет настройки JIT и `work_mem`. Результаты относятся к указанным условиям измерения.

## Тесты и лицензия

Выполните `composer test` из корня пакета с переменными подключения из раздела примеров. Интеграционные тесты используют реальный PostgreSQL и временные таблицы.

Пакет распространяется по [лицензии MIT](LICENSE).
