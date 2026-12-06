<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__) . '/examples/OrderStatusSource.php';
require dirname(__DIR__) . '/examples/OrderSubject.php';

use NPlus1\TemporalAnalytics\AnalyticsContext;
use NPlus1\TemporalAnalytics\AnalyticsEngine;
use NPlus1\TemporalAnalytics\Contracts\AnalyticsSubjectInterface;
use NPlus1\TemporalAnalytics\Contracts\DataSourceInterface;
use NPlus1\TemporalAnalytics\Example\OrderSubject;
use yii\db\Connection;
use yii\db\Query;
use yii\db\Expression;

new yii\console\Application(['id' => 'analytics-test', 'basePath' => __DIR__]);
$db = new Connection([
    'dsn' => getenv('TEST_PG_DSN') ?: 'pgsql:host=127.0.0.1;port=5432;dbname=analytics_test',
    'username' => getenv('TEST_PG_USER') ?: 'postgres',
    'password' => getenv('TEST_PG_PASSWORD') ?: '',
]);
$db->open();

function check($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true)
            . "\nActual: " . var_export($actual, true));
    }
}

function rejects(callable $fn): void
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('Expected InvalidArgumentException.');
}

try {
    // Temporary tables are session-local; no package migrations.
    $db->createCommand('CREATE TEMP TABLE example_orders (id integer primary key, department_id integer not null)')->execute();
    $db->createCommand('CREATE TEMP TABLE example_order_events (
        id integer primary key, order_id integer not null, status text not null, changed_at timestamp not null
    )')->execute();
    $db->createCommand()->batchInsert('example_orders', ['id','department_id'], [[1,1],[2,1],[3,2]])->execute();
    $db->createCommand()->batchInsert('example_order_events', ['id','order_id','status','changed_at'], [
        [1,1,'new','2026-11-30 09:00:00'],
        [2,1,'paid','2026-12-02 09:00:00'],
        [3,1,'closed','2026-12-02 18:00:00'],
        [4,2,'new','2026-12-02 10:00:00'],
        [5,3,'paid','2026-12-01 10:00:00'],
    ])->execute();

    $engine = new AnalyticsEngine($db, [new OrderSubject()]);
    $context = new AnalyticsContext('2026-12-01', '2026-12-03', ['departmentId' => 1]);
    $result = $engine->build('orders','status',$context);
    check(['2026-12-01','2026-12-02','2026-12-03'], $result['labels'], 'Date axis');
    check([
        ['id'=>'new','label'=>'New','data'=>[1,1,1]],
        ['id'=>'paid','label'=>'Paid','data'=>[0,0,0]],
        ['id'=>'closed','label'=>'Closed','data'=>[0,1,1]],
    ], $result['series'], 'History, same-day transitions, zero fill, filtering');

    $unfiltered = $engine->build('orders','status',new AnalyticsContext('2026-12-01','2026-12-03'));
    check([1,1,1], $unfiltered['series'][1]['data'], 'Unfiltered open interval');

    $db->createCommand("SET DateStyle TO 'SQL, DMY'")->execute();
    check($result, $engine->build('orders', 'status', $context), 'Result is independent of PostgreSQL DateStyle');
    $db->createCommand("SET DateStyle TO 'ISO, MDY'")->execute();

    $noMatches = new AnalyticsContext('2026-12-02', '2026-12-02', ['departmentId' => 99]);
    check([
        'labels' => ['2026-12-02'],
        'series' => [
            ['id' => 'new', 'label' => 'New', 'data' => [0]],
            ['id' => 'paid', 'label' => 'Paid', 'data' => [0]],
            ['id' => 'closed', 'label' => 'Closed', 'data' => [0]],
        ],
    ], $engine->build('orders', 'status', $noMatches), 'Single date and zero matches after filtering');

    $engine->register(new class implements AnalyticsSubjectInterface {
        public function getId(): string { return 'fixture'; }
        public function getTitle(): string { return 'Fixture'; }
        public function getFilters(): array { return []; }
        public function getDataSources(): array {
            return [
                'distinct' => new class implements DataSourceInterface {
                    public function getTitle(): string { return 'Distinct'; }
                    public function getLines(AnalyticsContext $context, Connection $db): array {
                        return [7=>'Seven', "a'b"=>'Quoted', 'missing'=>'Missing'];
                    }
                    public function getHistoryQuery(AnalyticsContext $context, Connection $db): Query {
                        return (new Query())->select(['itemId','lineId','date_start','date_end'])
                            ->from(new Expression(
                                "(VALUES (1,'7',date '2026-12-01',date '2026-12-02')," .
                                "(1,'7',date '2026-12-02',date '2026-12-03')," .
                                "(1,'7',date '2026-12-02',date '2026-12-03')," .
                                "(1,'a''b',date '2026-12-02',NULL::date)," .
                                "(2,'a''b',date '2026-12-03',NULL::date)," .
                                "(2,'unlisted',date '2026-12-01',NULL::date)) " .
                                'AS x("itemId","lineId",date_start,date_end)'
                            ));
                    }
                },
                'empty' => new class implements DataSourceInterface {
                    public function getTitle(): string { return 'Empty'; }
                    public function getLines(AnalyticsContext $context, Connection $db): array { return []; }
                    public function getHistoryQuery(AnalyticsContext $context, Connection $db): Query {
                        throw new RuntimeException('Empty lines must not query history.');
                    }
                },
            ];
        }
    });
    $plain = new AnalyticsContext('2026-12-01','2026-12-03');
    check([
        ['id'=>'7','label'=>'Seven','data'=>[1,1,1]],
        ['id'=>"a'b",'label'=>'Quoted','data'=>[0,1,2]],
        ['id'=>'missing','label'=>'Missing','data'=>[0,0,0]],
    ], $engine->build('fixture','distinct',$plain)['series'], 'Inclusive overlap, distinct per series, bound IDs and unlisted lines');
    check(['labels'=>$plain->getDates(),'series'=>[]], $engine->build('fixture','empty',$plain), 'Empty lines');
    $leapDay = new AnalyticsContext('2024-02-29', '2024-03-01', ['departmentId' => 1]);
    $leapResult = $engine->build('orders', 'status', $leapDay);
    check(['2024-02-29', '2024-03-01'], $leapResult['labels'], 'Leap day and month boundary');
    check([0, 0], $leapResult['series'][0]['data'], 'SQL calendar includes the leap day');
    rejects(fn() => new AnalyticsContext('2026-02-30','2026-03-01'));
    rejects(fn() => new AnalyticsContext("2026-12-01\0", '2026-12-03'));
    rejects(fn() => new AnalyticsContext('0000-12-01', '2026-12-03'));
    rejects(fn() => new AnalyticsContext('2026-12-03','2026-12-01'));
    rejects(fn() => $engine->build('missing','status',$plain));
    rejects(fn() => $engine->build('orders','missing',$plain));
    rejects(fn() => $engine->build('orders','status',new AnalyticsContext('2026-12-01','2026-12-03',['unknown'=>1])));
    rejects(fn() => $engine->build('orders','status',new AnalyticsContext('2026-12-01','2026-12-03',['departmentId'=>'1'])));
    rejects(fn() => $engine->register(new OrderSubject()));
    echo "PASS: temporal analytics integration checks\n";
    require __DIR__ . '/declarative.php';
} finally {
    $db->close();
}
