<?php

declare(strict_types=1);

use NPlus1\TemporalAnalytics\DataSource;
use yii\db\Connection;

require __DIR__ . '/bootstrap.php';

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

printReport($report);
