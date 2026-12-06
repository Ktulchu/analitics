<?php

declare(strict_types=1);

use NPlus1\TemporalAnalytics\DataSource;

require __DIR__ . '/bootstrap.php';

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

printReport($report);
