<?php

declare(strict_types=1);

use NPlus1\TemporalAnalytics\DataSource;
use NPlus1\TemporalAnalytics\DateFilter;
use yii\db\Expression;
use yii\db\Query;

Yii::$app->set('db', $db);
$db->createCommand('CREATE TEMP TABLE example_intervals (
    item_id int, line_id int, started_on date, ended_on date, kind text
)')->execute();
$db->createCommand()->batchInsert('example_intervals', ['item_id', 'line_id', 'started_on', 'ended_on', 'kind'], [
    [1, 10, '2024-02-28', '2024-02-29', 'primary'],
    [1, 10, '2024-02-29', '2024-03-01', 'primary'],
    [1, 10, '2024-02-29', '2024-03-01', 'primary'],
    [2, 2, '2024-02-29', '2024-02-29', 'secondary'],
    [3, 10, '2024-03-01', null, 'primary'],
    [4, 2, '2024-02-28', null, 'excluded'],
    [5, null, '2024-02-28', null, 'primary'],
])->execute();
$config = [
    'title' => 'Contracts',
    'table' => 'example_intervals',
    'fields' => [
        'itemId' => 't.item_id',
        'lineId' => 't.line_id',
        'date_start' => 't.started_on',
        'date_end' => 't.ended_on',
    ],
    'where' => ['or', ['t.kind' => 'primary'], ['and', ['t.kind' => 'secondary'], ['in', 't.item_id', [2, 99]]]],
];
$source = new DataSource($config + ['lines' => [10 => 'Primary', 99 => 'Unobserved', 2 => 'Secondary']]);
check([
    'labels' => ['2024-02-28', '2024-02-29', '2024-03-01', '2024-03-02'],
    'series' => [
        ['id' => '10', 'label' => 'Primary', 'data' => [1, 1, 2, 1]],
        ['id' => '99', 'label' => 'Unobserved', 'data' => [0, 0, 0, 0]],
        ['id' => '2', 'label' => 'Secondary', 'data' => [0, 1, 0, 0]],
    ],
], $source->getData('2024-02-28', '2024-03-02'), 'Order, filtering, overlaps, open and zero-length intervals');
check([[1], [0], [0]], array_column($source->getData('2024-03-03', '2024-03-03')['series'], 'data'),
    'Reusing a source for another period');

$auto = new DataSource($config, $db);
check(['2', '10'], array_column($auto->getData('2024-03-03', '2024-03-03')['series'], 'id'),
    'Series discovery ignores nulls, preserves numeric order and finds series outside the period');

$empty = $config;
$empty['where'] = ['t.kind' => "no'such kind"];
$constant = $empty;
$constant['fields']['lineId'] = '1';
$db->createCommand("SET DateStyle TO 'SQL, DMY'")->execute();
check(['labels' => ['2024-02-29'], 'series' => []],
    (new DataSource($empty))->getData('2024-02-29', '2024-02-29'), 'Empty history and non-ISO DateStyle');

$logger = Yii::getLogger();
$queryCount = count($logger->getProfiling(['yii\db\Command::query']));
check([
    'labels' => ['2024-02-29'],
    'series' => [['id' => '1', 'label' => 'Contracts', 'data' => [0]]],
], (new DataSource($constant))->getData('2024-02-29', '2024-02-29'), 'Empty history retains a constant line');
check(1, count($logger->getProfiling(['yii\db\Command::query'])) - $queryCount,
    'Constant integer line uses one SQL query');
$db->createCommand('RESET DateStyle')->execute();

$text = $config;
$text['fields']['lineId'] = new Expression(
    "CASE t.line_id WHEN 2 THEN :quoted_line WHEN 10 THEN '01' END",
    [':quoted_line' => 'a,"\\{}']
);
$text['lines'] = [1 => 'Different from 01', '01' => 'Padded', 'a,"\\{}' => 'Quoted'];
check([[0], [1], [1]], array_column((new DataSource($text))->getData('2024-02-29', '2024-02-29')['series'], 'data'),
    'Text IDs keep their representation and special characters');
$wide = $config + ['lines' => [10 => 'Primary', '2147483648' => 'Outside int4']];
check([[1], [0]], array_column((new DataSource($wide))->getData('2024-02-29', '2024-02-29')['series'], 'data'),
    'An integer series outside the history type range stays zero-filled');
$wide['fields']['lineId'] = 't.line_id::bigint + 2147483648';
$wide['lines'] = ['2147483658' => 'Bigint'];
check([[1]], array_column((new DataSource($wide))->getData('2024-02-29', '2024-02-29')['series'], 'data'),
    'Native bigint IDs remain exact');

$db->createCommand('CREATE TEMP TABLE example_changes (id int, item_id int, active bool, changed_at timestamptz)')->execute();
$db->createCommand()->batchInsert('example_changes', ['id', 'item_id', 'active', 'changed_at'], [
    [1, 1, true, '2024-03-31 00:30:00+00'],
    [2, 1, false, '2024-03-31 01:00:00+00'],
])->execute();
$timeline = new class(['title' => 'State']) extends DataSource {
    protected function getHistoryQuery(): Query
    {
        $columns = ['id', 'item_id', 'active', 'changed_at'];
        $events = (new Query())->select($columns)->from('example_changes')->where(['active' => true])
            ->union((new Query())->select($columns)->from('example_changes')->where(['active' => false]), true);
        return (new Query())->withQuery($events, 'events')->select([
            'itemId' => 'item_id',
            'lineId' => new Expression('CASE WHEN active THEN 1 ELSE 2 END'),
            'date_start' => 'changed_at',
            'date_end' => new Expression('LEAD(changed_at) OVER (PARTITION BY item_id ORDER BY changed_at, id)'),
        ])->from('events');
    }

    protected function getLines(Query $history): array
    {
        return [1 => 'Active', 2 => 'Inactive'];
    }
};
$from = '2024-03-31 00:29:30';
$to = '2024-03-31 01:00:30';
$minutes = $timeline->getData($from, $to, 'minute');
check(['2024-03-31 00:29', '2024-03-31 01:00'], [$minutes['labels'][0], $minutes['labels'][31]],
    'Minute bucket truncation, including the bucket containing each endpoint');
check([0, 1, 1], array_slice($minutes['series'][0]['data'], 0, 3), 'Minute start snapshot');
check([1, 1], array_map(fn ($series) => $series['data'][31], $minutes['series']),
    'Inclusive transition can count in both series');
check([[0, 1], [0, 1]], array_column($timeline->getData($from, $to, 'hour')['series'], 'data'),
    'Hour snapshot differs from any occurrence in the hour');
$db->createCommand("SET TIME ZONE 'Europe/Berlin'")->execute();
check($minutes, $timeline->getData($from, $to, 'minute'), 'UTC instants across a session DST transition');
check([[0, 1], [0, 1]], array_column($timeline->getData($from, $to, 'hour')['series'], 'data'),
    'UTC hour snapshots are independent of session timezone');
$constantInstant = new DataSource([
    'title' => 'UTC starts',
    'table' => 'example_changes',
    'fields' => [
        'itemId' => 't.item_id',
        'lineId' => '1',
        'date_start' => 't.changed_at',
        'date_end' => 'NULL::timestamptz',
    ],
]);
check([[0, 1]], array_column($constantInstant->getData($from, $to, 'hour')['series'], 'data'),
    'The one-query path also uses UTC for timestamp with time zone');
$mixedBounds = $config;
$mixedBounds['fields']['date_start'] = "t.started_on::timestamp + interval '1 microsecond'";
$mixedBounds['fields']['date_end'] = "t.ended_on::timestamp AT TIME ZONE 'UTC'";
$mixedBounds['lines'] = [10 => 'Primary'];
check([[0, 1, 1]], array_column((new DataSource($mixedBounds))->getData('2024-02-28', '2024-03-01')['series'], 'data'),
    'Mixed timestamp types preserve sub-second interval bounds and UTC daily snapshots');
$db->createCommand('RESET TIME ZONE')->execute();

$months = $source->getData('2024-01-31 23:59', '2024-03-01 01:10', 'month');
check(['2024-01-01', '2024-02-01', '2024-03-01'], $months['labels'], 'Month boundaries');
check([0, 0, 2], $months['series'][0]['data'], 'Month start snapshots');
$quarters = $source->getData('2023-12-31', '2024-04-01', 'quarter');
check(['2023-10-01', '2024-01-01', '2024-04-01'], $quarters['labels'], 'Quarter and year boundaries');
check([0, 0, 1], $quarters['series'][0]['data'], 'Quarter start snapshots');
rejects(fn () => new DateFilter("2024-02-29\0", '2024-03-01'));
rejects(fn () => new DateFilter('2023-02-29', '2023-03-01'));
rejects(fn () => new DateFilter('2024-02-29T00:00:00+03:00', '2024-03-01'));
rejects(fn () => new DateFilter('2024-03-01', '2024-02-29'));
rejects(fn () => new DateFilter('2024-02-29', '2024-03-01', 'week'));
echo "PASS: declarative PostgreSQL integration checks\n";
