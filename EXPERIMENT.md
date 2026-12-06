# Declarative historical analytics prototype

```php
$source = new \NPlus1\TemporalAnalytics\DataSource([
    'title' => 'Exclusive contracts',
    'table' => 'example_contracts',
    'fields' => [
        'itemId' => 't.id',
        'lineId' => '1',
        'date_start' => 't.started_on',
        'date_end' => 't.ended_on',
    ],
    'where' => ['t.kind' => 'exclusive'],
    'lines' => [1 => 'Exclusive contracts'], // optional; preserves empty series
]);
$data = $source->getData('2026-01-01', '2026-01-31');
```

Default connection: Yii::$app->db. Optional second constructor argument
overrides it. Configuration is trusted server-side code, not HTTP input.
Fields are SQL expressions, where uses native Yii2 conditions.
The history contract is itemId, lineId, date_start, date_end.

AbstractDataSource -> DataSource -> optional application subclass.
Override getHistoryQuery(), getLines(), getDateRangeQuery(), or buildQuery()
for custom behavior. No additional runtime filters or joins are implemented.
The previous subject/source API remains for comparison.

Original CRM comparison: preserve date/line grid, LEFT JOIN, inclusive
interval bounds and COUNT(DISTINCT itemId). NULL end is open-ended.
For exact original daily behavior use DATE expressions for both bounds,
including the original coalesce to current_date if desired.
For minute/hour use timestamps. Prototype samples at bucket start
(date_trunc), not overlap or end-of-bucket counts. This is a provisional
choice pending owner confirmation. Inputs are interpreted as UTC;
configure PostgreSQL session timezone consistently for timestamptz.
Optional lines map supplies names and retains zero-only series;
otherwise distinct IDs are discovered from history (extra query).
No chart-specific formatting. Output labels/series follows previous PR.

Pending: real PostgreSQL integration tests, original query parity,
DateStyle/timezone checks, empty history, multiple lines, CTE/UNION,
minute/hour/month/quarter boundaries and performance. No release or merge.
