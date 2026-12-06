<?php

declare(strict_types=1);

use NPlus1\TemporalAnalytics\DataSource;

require __DIR__ . '/bootstrap.php';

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

printReport($report);
