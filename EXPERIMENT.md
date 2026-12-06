# Declarative historical analytics

`AbstractDataSource` runs the historical calculation. `DataSource` builds a
history query from application configuration and can be subclassed for custom
queries. `DateFilter` validates the range and time grouping. The existing
`AnalyticsEngine` API is also available.

After adding the Git repository to your application's Composer configuration
as shown in the [README](README.md), select the experimental branch.

```sh
composer require ktulchu/yii2-temporal-analytics:dev-experiment/indicator-composition
```

## Configuration-only source

With a Yii2 application and a PostgreSQL connection configured as
`Yii::$app->db`, create a synthetic table and row for this example.

```sql
CREATE TABLE example_contracts (
    id integer PRIMARY KEY,
    kind text NOT NULL,
    started_on date NOT NULL,
    ended_on date
);
INSERT INTO example_contracts VALUES (1, 'exclusive', DATE '2026-01-02', NULL);
```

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
// labels: ['2026-01-01', '2026-01-02', '2026-01-03']
// series: [['id' => '1', 'label' => 'Exclusive contracts', 'data' => [0, 1, 1]]]
```

Pass a `yii\db\Connection` as the second constructor argument to select a
different connection. Configuration belongs to trusted application code.
Fields are SQL strings or `yii\db\Expression` instances, `t` is the table
alias, and `where` accepts native Yii2 conditions with bound values.

Use an optional `lines` map to set the order and titles and retain series
without data. A plain integer literal such as `'1'` defines a single series
with the source title, including for empty history, using one SQL query.
Other expressions trigger a separate distinct-ID query over the filtered
history. Discovery sorts by the database ID value and excludes null IDs.
An empty result from discovery returns the time axis and an empty series list.
For nonliteral IDs, the aggregate also uses a zero-row query to inspect the
history column types. The grid binds a typed array of IDs and preserves
native integer comparisons when the history and configured IDs allow it.

## Custom history query

The query converts each ordered event into an inclusive history interval.

```sql
CREATE TABLE example_status_events (
    id integer PRIMARY KEY,
    item_id integer NOT NULL,
    status_id integer NOT NULL,
    changed_at timestamptz NOT NULL
);
INSERT INTO example_status_events VALUES
    (1, 1, 1, TIMESTAMPTZ '2026-01-01 00:00:00+00'),
    (2, 1, 2, TIMESTAMPTZ '2026-01-02 00:00:00+00');
```

```php
use NPlus1\TemporalAnalytics\DataSource;
use yii\db\Expression;
use yii\db\Query;

final class StatusHistory extends DataSource
{
    protected function getHistoryQuery(): Query
    {
        return (new Query())->select([
            'itemId' => 'item_id',
            'lineId' => 'status_id',
            'date_start' => 'changed_at',
            'date_end' => new Expression(
                'LEAD(changed_at) OVER (PARTITION BY item_id ORDER BY changed_at, id)'
            ),
        ])->from('example_status_events');
    }

    protected function getLines(Query $history): array
    {
        return [1 => 'Open', 2 => 'Closed'];
    }
}

$source = new StatusHistory(['title' => 'Daily status']);
$report = $source->getData('2026-01-01', '2026-01-03', 'day');
// Open: [1, 1, 0]. Closed: [0, 1, 1].
```

Return a `yii\db\Query` with the exact aliases `itemId`, `lineId`,
`date_start` and `date_end`. IDs may be integers or strings. Express joins,
CTEs, unions, filters and window functions in the application query.
Override `getLines()` for an application-specific directory of series.
The `:__ta_` parameter prefix and `ta_dates`, `ta_lines` and `ta_history`
CTE names are reserved for the calculation.

## Time and counting rules

The default grouping is `day`. Other units are `minute`, `hour`, `month` and
`quarter`. Inputs accept `YYYY-MM-DD`, `YYYY-MM-DD HH:MM` and
`YYYY-MM-DD HH:MM:SS` in UTC. Dates represent midnight. History bounds may
be PostgreSQL `date`, `timestamp` or `timestamptz`. A `date` or a timestamp
without a time zone represents UTC, and `timestamptz` represents an instant.
Convert local history values to UTC in the source. When extracting a date
from an instant in SQL, specify the intended time zone before casting.

The prototype truncates both requested endpoints to their containing bucket
and samples every bucket at its start, including both endpoint buckets.
For example, the first hourly sample for 10:30–11:15 is at 10:00. An object
active from 10:40 to 10:55 contributes nothing to the 10:00 snapshot. An
end-of-bucket snapshot would count the object only if still active at the
end of the hour. A whole-bucket distinct count would include it because
its interval overlaps the hour.

Interval endpoints are inclusive and a null end is open. An item can count
in two series at the exact transition instant if the source sets the old
interval's end equal to the new interval's start. Duplicate intervals for
an item in the same series count once. To reproduce an older source that
capped history at the current date or excluded null ends, express that
rule in the history query. The start-of-bucket rule remains provisional.

Limit ranges and series counts in the host. A date × series grid is joined
to history before deduplication. Use a repeatable read transaction if
dynamic series discovery and counting need to share a database snapshot.
