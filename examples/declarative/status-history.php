<?php

declare(strict_types=1);

use NPlus1\TemporalAnalytics\DataSource;
use yii\db\Expression;
use yii\db\Query;

require __DIR__ . '/bootstrap.php';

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

printReport($report);
