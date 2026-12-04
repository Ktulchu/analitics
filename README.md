# N+1 Temporal Analytics — Yii2 / PostgreSQL

Experimental v0.1 extraction of the original daily historical analytics module.
The original CRM-specific source remains in the main branch. This branch is a
standalone Composer library, not a Yii controller or ready-made dashboard.

## Purpose

Count distinct entities belonging to a series/category on each historical day.
Uses PostgreSQL CTEs, generate_series, a date × category grid and a left join
against historical intervals. Missing values are zero-filled. The result is a
plain PHP array, independent of Chart.js and UI.

## Requirements

PHP 8.x (8.0 or later), Yii2 2.0.49+, PostgreSQL, pdo_pgsql.
PHP 7.x is not supported. Use an upstream-supported PHP release in production;
compatibility with older PHP 8.x releases does not imply security support.
The CI matrix exercises PHP 8.0 through 8.5 against PostgreSQL 16.
Composer consumers must configure Yii2's asset dependencies (e.g. Asset
Packagist at the root project level). The package is not published to Packagist.

## Integration

Implement AnalyticsSubjectInterface (subject ID, title, named report sources
and supported filters), and DataSourceInterface (title, line ID-to-label
map, history query). See the synthetic examples/OrderSubject.php and
examples/OrderStatusSource.php. Examples are not part of production autoloading.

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

The source returns a yii\db\Query using four exact output column names:

| Column | Meaning |
| --- | --- |
| itemId | Non-null entity identifier |
| lineId | Series identifier (integer or string) |
| date_start | Inclusive start date (PostgreSQL date) |
| date_end | Inclusive end date (PostgreSQL date), NULL means open-ended |

Each source applies domain filters and authorization constraints itself.
The engine rejects undeclared filter names; it does not automatically implement
filter semantics or access control. Use parameterized queries. Never trust raw
HTTP parameters or allow callers to select arbitrary SQL identifiers. Prefix
:__ta_ and CTE names ta_dates, ta_lines and ta_history are reserved for the
engine. Use a consistent business timezone when converting timestamps to dates.

Overlapping intervals for the same item and series do not double count;
an item can count in multiple series on one day if the source emits overlapping
intervals across series. The included event-history example uses LEAD and an
inclusive end of next_date - 1 for end-of-day state; it deliberately avoids
the double-count-on-transition-day behavior of the original inclusive intervals.

No automatic schema creation or migrations. The host supplies its own database,
domain tables, history, authorization and filters. Only daily distinct counts
are implemented in v0.1, not arbitrary sums, averages or SQL dialects.
Cap requested date ranges and category counts at the application boundary:
the dense grid grows as dates × categories. Use a transaction/snapshot at
the caller if line discovery and query execution must see the same data.

## Testing

    composer install
    TEST_PG_DSN='pgsql:host=127.0.0.1;port=5432;dbname=analytics_test' \
      TEST_PG_USER=postgres TEST_PG_PASSWORD=secret composer test

The integration script uses session-local temporary synthetic tables. It
checks history before the period, same-day state changes, zero-fill, distinct
counts, numeric/string IDs, filters, empty results and invalid inputs.
It does not modify existing application tables.
