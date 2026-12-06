<?php

declare(strict_types=1);

use yii\db\Connection;

require getcwd() . '/vendor/autoload.php';
require getcwd() . '/vendor/yiisoft/yii2/Yii.php';

$dbConfig = [
    'dsn' => getenv('TEST_PG_DSN') ?: 'pgsql:host=127.0.0.1;port=5432;dbname=analytics_test',
    'username' => getenv('TEST_PG_USER') ?: 'postgres',
    'password' => getenv('TEST_PG_PASSWORD') ?: '',
];
$db = new Connection($dbConfig);
new yii\console\Application([
    'id' => 'temporal-analytics-examples',
    'basePath' => __DIR__,
    'components' => ['db' => $db],
]);
loadFixtures($db);

function loadFixtures(Connection $connection): void
{
    $connection->open();
    $connection->pdo->exec(file_get_contents(__DIR__ . '/fixtures.sql'));
}

function printReport(array $report): void
{
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
}
