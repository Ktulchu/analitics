# Temporal Analytics for Yii2 and PostgreSQL

[![Latest Stable Version](https://poser.pugx.org/ktulchu/yii2-temporal-analytics/v/stable)](https://packagist.org/packages/ktulchu/yii2-temporal-analytics) [![Total Downloads](https://poser.pugx.org/ktulchu/yii2-temporal-analytics/downloads)](https://packagist.org/packages/ktulchu/yii2-temporal-analytics) [![License](https://poser.pugx.org/ktulchu/yii2-temporal-analytics/license)](https://packagist.org/packages/ktulchu/yii2-temporal-analytics) [![CI](https://github.com/Ktulchu/analitics/actions/workflows/integration.yml/badge.svg?branch=release%2F1.1)](https://github.com/Ktulchu/analitics/actions/workflows/integration.yml)

[Русская документация](README.ru.md) · [Changelog](CHANGELOG.md)

Build reports from historical state intervals. For each point on the time axis, the package counts how many distinct items were in each series. This lets you compare past workloads and category trends even when the current state of an item has changed. The result is a plain PHP array suitable for JSON, charts, or exports.

## Requirements

- PHP 8.x (8.0 or later) with PDO and `pdo_pgsql`.
- Yii2 ^2.0.49 and Composer 2.
- PostgreSQL 16 or later. CI covers PostgreSQL 16 with PHP 8.0–8.5. Release examples and performance measurements also run on PostgreSQL 17.12.

## Install with Composer

The package is available on [Packagist](https://packagist.org/packages/ktulchu/yii2-temporal-analytics). Run from the root of a configured Yii2 application:

```sh
composer require ktulchu/yii2-temporal-analytics
```

If Yii2 asset dependencies and Composer plugin permissions are not yet configured in the root project, first run:

```sh
composer config repositories.asset-packagist composer https://asset-packagist.org
composer config allow-plugins.yiisoft/yii2-composer true
```

## Run the examples

Configure `Yii::$app->db` with a PostgreSQL connection. The standard API is `DataSource`. The runnable examples below bootstrap Yii2 and load [synthetic SQL fixtures](examples/declarative/fixtures.sql) into session-local tables. Use an existing test database and run the commands from your application root.

```sh
export TEST_PG_DSN='pgsql:host=127.0.0.1;port=5432;dbname=analytics_test'
export TEST_PG_USER=postgres
export TEST_PG_PASSWORD='your-test-password'

for example in basic multiple-series status-history alternate-connection; do
  php "vendor/ktulchu/yii2-temporal-analytics/examples/declarative/$example.php"
done
```

From a package checkout, run `composer install` and use the same commands with `examples/declarative/` as the script directory.

### One series

Use trusted application configuration. The source aliases its table as `t`. Field values are SQL strings or `yii\db\Expression` instances, and `where` accepts native Yii2 conditions with bound values. The integer literal `'1'` defines a single series using the source title, including when its history is empty.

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

The [runnable example](examples/declarative/basic.php) returns:

```json
{
  "labels": ["2026-01-01", "2026-01-02", "2026-01-03"],
  "series": [
    {"id": "1", "label": "Exclusive contracts", "data": [0, 1, 2]}
  ]
}
```

### Multiple series

Supply `lines` as a map of IDs to labels to set the output order and keep empty series. With the fixture data, North returns `[0, 1, 1]`, South `[1, 1, 1]` and West `[0, 0, 0]`. [Runnable example](examples/declarative/multiple-series.php)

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

When `lines` is omitted, a variable `lineId` is discovered from the entire filtered history, excluding null IDs. Discovery uses a separate query and sorts by ID. An empty discovery returns the time axis and an empty series list. The aggregate uses a zero-row query to inspect history column types for variable IDs.

### Complex history with a CTE and a window function

Subclass `DataSource` to supply a custom query. Here, a CTE uses `LEAD` to pair each event with the next one for the same item. Because interval boundaries are inclusive, a transition at midnight can count in both series at that day's sample. The fixture returns Open `[1, 1, 0]` and Closed `[0, 1, 1]`. [Runnable example](examples/declarative/status-history.php)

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

### Alternate database connection

Pass an existing `yii\db\Connection` as the second constructor argument. The example bootstrap provides `$dbConfig` and `loadFixtures()`. For an application, pass its reporting connection and use its own tables. The example opens a second connection even when both DSNs point to the same test database. [Runnable example](examples/declarative/alternate-connection.php)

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

## History query contract

The query must expose these four aliases.

| Field | Meaning |
| --- | --- |
| `itemId` | Integer or string item identifier used for distinct counting. |
| `lineId` | Integer or string series identifier. The output returns series IDs as strings. |
| `date_start` | Inclusive start as PostgreSQL `date`, `timestamp`, or `timestamptz`. |
| `date_end` | Inclusive end with the same supported types. `NULL` leaves the interval open. |

Use bound values in Yii conditions and expressions. Keep table names, field expressions and any joins in application-controlled code. The `:__ta_` prefix and the internal `ta_dates`, `ta_lines`, `ta_history`, `ta_grid`, and `ta_bounds` CTE names are reserved.

## Time grouping and interval rules

`getData($from, $to, $groupBy)` supports `minute`, `hour`, `day` (default), `month`, and `quarter`. Inputs accept `YYYY-MM-DD`, `YYYY-MM-DD HH:MM`, or `YYYY-MM-DD HH:MM:SS` in UTC. A date represents midnight.

Both endpoints are truncated to their containing bucket. The calculation samples the start of each bucket, including the first and last. For a request from 10:30 to 11:15 grouped by hour, the samples are at 10:00 and 11:00. An item active only from 10:40 to 10:55 falls between those samples.

History written as `date` or `timestamp` without a time zone is interpreted as UTC. A `timestamptz` represents an instant and is normalized to UTC. If your source extracts a business date from an instant, specify the intended time zone before casting. Overlapping rows for the same item and series count once. An item can count in two series if both intervals include the sample.

## Architecture and extension points

- `AbstractDataSource` builds the time × series grid and aggregates matching history with `COUNT(DISTINCT itemId)`. Empty grid cells produce zeroes.
- `DataSource` implements the configuration API and returns `labels` and `series`. Use `getHistoryQuery()` for custom joins, CTEs and interval construction, and `getLines()` for an application-specific directory.
- `DateFilter` validates the period and grouping. The host application supplies its schema, authorization, and PostgreSQL connection.
- `AnalyticsEngine`, `AnalyticsContext`, `AnalyticsSubjectInterface`, and `DataSourceInterface` remain available for existing integrations. See the [previous integration example](examples/OrderSubject.php).

Cap the requested range and series count in the host. A dense grid can produce many intermediate matches. Use a repeatable read transaction when dynamic series discovery and counting need to share a database snapshot.

## Performance

PostgreSQL 17.12, 40,000 synthetic historical intervals, `work_mem = 4 MB`. Median of 12 interleaved runs after warm-up. Timings include required type lookup and, in the corresponding column, automatic series discovery.

| Scenario | JIT | Configured series, ms | Automatic series discovery, ms |
| --- | --- | ---: | ---: |
| 31 days, four series | ON | 137.19 | 141.09 |
| 31 days, four series | OFF | 144.47 | 145.34 |
| 31 days, constant series | ON | 83.34 | — |
| 31 days, constant series | OFF | 87.14 | — |
| 120 days, four series | ON | 494.31 | 500.38 |
| 120 days, four series | OFF | 485.39 | 481.87 |

The package does not change JIT or `work_mem` settings. Results apply to the stated benchmark conditions.

## Tests and license

Run `composer test` from the package root using the test connection variables above. The integration suite uses real PostgreSQL and temporary tables.

The package is licensed under the [MIT License](LICENSE).
