# Temporal Analytics for Yii2 and PostgreSQL

Version 0.1.0 counts distinct entities in each series on each historical day.
It uses PostgreSQL CTEs and `generate_series` to join a date × series grid
to historical intervals. The result is a plain PHP array with zeroes for
date/series combinations without matching entities.

## Requirements

PHP 8.x with PDO and `pdo_pgsql`, Yii2 2.0.49 or later in the 2.x series,
and PostgreSQL. CI runs PHP 8.0–8.5 against PostgreSQL 16.

## Installation

Run these commands from the root of your Yii2 application. The repository and
plugin settings are root Composer settings. Reuse them if already configured.

```sh
composer config repositories.asset-packagist composer https://asset-packagist.org
composer config allow-plugins.yiisoft/yii2-composer true
composer config repositories.temporal-analytics git https://github.com/Ktulchu/analitics.git
composer require ktulchu/yii2-temporal-analytics:dev-feature/yii2-temporal-analytics-v01
```

The version constraint selects the v0.1.0 development branch while a version
tag is pending. Commit the application's `composer.lock` to pin the revision.

## Integration

The experimental branch also offers a [declarative DataSource](EXPERIMENT.md)
with a configuration-only example and a custom history query example.

Configure `Yii::$app->db` with a PostgreSQL DSN and your application's database
credentials. Implement the two interfaces in your application's namespace.
The synthetic [OrderSubject](examples/OrderSubject.php) and
[OrderStatusSource](examples/OrderStatusSource.php) can be copied into the
application and adapted. The example uses the tables and rows defined in
[the PostgreSQL integration test](tests/integration.php).

    $analytics = new \NPlus1\TemporalAnalytics\AnalyticsEngine(
        Yii::$app->db,
        [new \MyApp\Analytics\OrderSubject()]
    );

    $result = $analytics->build(
        'orders',
        'status',
        new \NPlus1\TemporalAnalytics\AnalyticsContext(
            '2026-12-01',
            '2026-12-03',
            ['departmentId' => 1]
        )
    );

Result:

    [
        'labels' => ['2026-12-01', '2026-12-02', '2026-12-03'],
        'series' => [
            ['id' => 'new', 'label' => 'New', 'data' => [1, 1, 1]],
            ['id' => 'paid', 'label' => 'Paid', 'data' => [0, 0, 0]],
            ['id' => 'closed', 'label' => 'Closed', 'data' => [0, 1, 1]],
        ],
    ]

### Historical query contract

- `AnalyticsEngine` registers subjects, selects a source, validates filter
  names, runs the aggregation on the supplied connection and returns the array.
- `AnalyticsContext` holds inclusive `YYYY-MM-DD` dates and filter values.
  Invalid dates and reversed ranges raise `InvalidArgumentException`.
- `AnalyticsSubjectInterface` supplies a unique subject ID, a title, named
  report sources and supported filter IDs with display labels.
- `DataSourceInterface` supplies a title, a series ID-to-label map and a history
  query. Series follow the map's insertion order, IDs are returned as strings,
  and each integer count aligns with the corresponding date in `labels`.

The source returns a `yii\db\Query` with these output columns.

| Column | Meaning |
| --- | --- |
| itemId | Non-null entity identifier |
| lineId | Series identifier (integer or string) |
| date_start | Inclusive start date (PostgreSQL date) |
| date_end | Inclusive end date (PostgreSQL date), NULL means open-ended |

Each source validates filter values and applies domain filters and access
restrictions to its data. Bind values through Yii's query builder and use
application-owned SQL identifiers. The `:__ta_` parameter prefix and CTE names
`ta_dates`, `ta_lines` and `ta_history` are reserved for the engine. Use a
consistent business timezone when converting timestamps to dates.

Overlapping intervals for the same item and series do not double count;
an item can count in multiple series on one day if the source emits overlapping
intervals across series. The event-history example uses `LEAD` and an inclusive
end of `next_date - 1` so only the last state of an item counts on each day.

### v0.1.0 scope

The host supplies the database schema, history, authorization, filters and
any visualization. The supported aggregation is daily distinct entity count
on PostgreSQL. Cap ranges and series counts in the application. The dense
grid grows as dates × series, and long intervals can produce millions of
intermediate matches before deduplication. Use a transaction with repeatable
read isolation when dynamic series discovery and the aggregation must share
the same snapshot.

## Testing

    composer install
    TEST_PG_DSN='pgsql:host=127.0.0.1;port=5432;dbname=analytics_test' \
      TEST_PG_USER=postgres TEST_PG_PASSWORD=secret composer test

The integration script uses session-local temporary synthetic tables. It
checks history before the period, same-day state changes, zero-fill, distinct
counts, numeric/string IDs, filters, empty results and invalid inputs.
It does not modify existing application tables.
