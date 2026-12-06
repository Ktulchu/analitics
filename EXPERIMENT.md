# Single-indicator composition experiment

This branch is a prototype, not a release. Existing subject/source API remains intact.

```php
$source = new \NPlus1\TemporalAnalytics\DataSource(
    Yii::$app->db,
    new \NPlus1\TemporalAnalytics\Example\ExclusiveContracts()
);
$data = $source->getData(
    new \NPlus1\TemporalAnalytics\AnalyticsContext('2026-01-01', '2026-01-31')
);
```

The example requires a host table example_contracts (id, started_on DATE,
ended_on DATE nullable, kind). Include the example class manually or copy
it to the application's autoloaded namespace.

One indicator describes one metric through getTitle() and getHistory().
The history query projects itemId, date_start and date_end. The facade
adds a constant lineId in an outer query, preserving the indicator's
projection, grouping and UNION structure. The existing aggregation is reused.
The output remains labels and series with one series. Multiple indicators
are calculated by separate instances.

Generic filters and additional grouping are intentionally undecided.
Nonempty context filters are rejected rather than silently ignored.
Host authorization and domain conditions remain the indicator's responsibility.
No SQL performance optimization is attempted.

Next: validate the new facade on real PostgreSQL, including CTEs, UNION,
overlapping intervals, empty history and zero-fill; compare performance
with the existing API. Do not merge or publish before owner approval.
