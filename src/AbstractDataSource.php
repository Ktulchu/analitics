<?php
declare(strict_types=1);

namespace NPlus1\TemporalAnalytics;

use InvalidArgumentException;
use Yii;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;

abstract class AbstractDataSource
{
    protected Connection $db;

    public function __construct(?Connection $db = null)
    {
        $this->db = $db ?? Yii::$app->db;
        if ($this->db->getDriverName() !== 'pgsql') {
            throw new InvalidArgumentException('PostgreSQL connection required.');
        }
    }

    abstract public function getTitle(): string;
    abstract protected function getHistoryQuery(): Query;
    abstract protected function getLines(Query $history): array;

    protected function getDateRangeQuery(DateFilter $period): Query
    {
        // Sample at the start of each bucket, preserving the original daily semantics.
        $dayOrLarger = !in_array($period->groupBy, ['minute', 'hour'], true);
        return (new Query())
            ->select(['d' => new Expression($dayOrLarger ? 'ta_point::date' : 'ta_point')])
            ->from(new Expression(
                "generate_series(date_trunc(:__ta_unit, CAST(:__ta_from AS timestamp)), " .
                "date_trunc(:__ta_unit, CAST(:__ta_to AS timestamp)), CAST(:__ta_step AS interval)) AS ta_point"
            ))
            ->addParams([
                ':__ta_unit' => $period->groupBy,
                ':__ta_from' => $period->from->format('Y-m-d H:i:s'),
                ':__ta_to' => $period->to->format('Y-m-d H:i:s'),
                ':__ta_step' => $period->step(),
            ]);
    }

    protected function buildQuery(Query $history, array $lines, DateFilter $period): Query
    {
        $expression = $history->select['lineId'] ?? null;
        $literal = $expression instanceof Expression && empty($history->union)
            && $expression->expression === (string) (int) $expression->expression;
        $types = $literal ? ['lineId' => self::integerType((int) $expression->expression)] : $this->getHistoryTypes($history);
        $ids = array_keys($lines);
        $lineType = self::lineType($types['lineId'], $ids);
        $singleLiteral = $literal && count($ids) === 1;
        $boundIds = $singleLiteral ? (string) $ids[0] : self::pgArray($ids);
        $lineSql = $singleLiteral ? "CAST(:__ta_lines AS $lineType)" : "unnest(CAST(:__ta_lines AS {$lineType}[]))";
        $lineQuery = (new Query())
            ->select(['lineId' => new Expression($lineSql)])
            ->addParams([':__ta_lines' => $boundIds]);
        $startType = $types['date_start'] ?? null;
        $endType = $types['date_end'] ?? null;

        $calendar = $this->getDateRangeQuery($period);
        $grid = new Query();
        if (!$singleLiteral) {
            $grid->withQuery($calendar, 'ta_dates');
        }
        $grid
            ->withQuery($lineQuery, 'ta_lines')
            ->select(['d' => 'd.d', 'lineId' => 'l.lineId'])
            ->from(['d' => 'ta_dates'])
            ->join('CROSS JOIN', ['l' => 'ta_lines']);

        $normalized = (new Query())
            ->withQuery($history, 'ta_history')
            ->select([
                'itemId' => 'h.itemId',
                'lineId' => $lineType === 'text' ? new Expression('CAST(h."lineId" AS text)') : 'h.lineId',
                'date_start' => self::utcBound('h.date_start', $startType),
                'date_end' => self::utcBound('h.date_end', $endType),
            ])
            ->from(['h' => 'ta_history']);
        if ($literal) {
            // Evaluate the polymorphic bounds once per history row in the one-query path.
            $normalized->offset(0);
        }
        if ($singleLiteral) {
            $window = (new Query())
                ->select(['first_point' => new Expression('min(d.d)'), 'last_point' => new Expression('max(d.d)')])
                ->from(['d' => 'ta_dates']);
            $normalized = (new Query())
                ->select(['b.*'])
                ->from(['b' => $normalized])
                ->join('CROSS JOIN', ['w' => $window])
                ->where("b.date_start <= w.last_point AND COALESCE(b.date_end, TIMESTAMP 'infinity') >= w.first_point");
        }
        $end = $endType === 'date' ? "DATE 'infinity'" : "TIMESTAMP 'infinity'";
        $counts = new Query();
        if ($singleLiteral) {
            $counts->withQuery($calendar, 'ta_dates');
        }
        $counts
            ->withQuery($normalized, 'ta_bounds')
            ->withQuery($grid, 'ta_grid')
            ->select([
                'd' => 'g.d',
                'lineId' => 'g.lineId',
                'ct' => new Expression('count(distinct h."itemId")'),
            ])
            ->from(['g' => 'ta_grid'])
            ->leftJoin(['h' => 'ta_bounds'],
                "g.d BETWEEN h.date_start AND COALESCE(h.date_end, $end) AND g.\"lineId\" = h.\"lineId\"")
            ->groupBy(['g.d', 'g.lineId']);

        return (new Query())
            ->select([
                'label' => new Expression("to_char(c.d, 'YYYY-MM-DD HH24:MI:SS')"),
                'lineId' => 'c.lineId',
                'ct' => 'c.ct',
            ])
            ->from(['c' => $counts])
            ->orderBy(['c.d' => SORT_ASC, 'c.lineId' => SORT_ASC]);
    }

    private static function lineType(?string $type, array $ids): string
    {
        if (!in_array($type, ['int2', 'int4', 'int8'], true) || array_filter($ids, 'is_int') !== $ids) {
            return 'text';
        }

        // Widen the bound array to keep configured but unrepresentable IDs zero-filled.
        if ($type === 'int2' && (min($ids) < -32768 || max($ids) > 32767)) {
            $type = 'int4';
        }
        if ($type === 'int4' && (self::integerType(min($ids)) === 'int8' || self::integerType(max($ids)) === 'int8')) {
            $type = 'int8';
        }
        return $type;
    }

    private static function integerType(int $id): string
    {
        return $id >= -2147483648 && $id <= 2147483647 ? 'int4' : 'int8';
    }

    private function getHistoryTypes(Query $history): array
    {
        $fields = ['lineId', 'date_start', 'date_end'];
        $command = (new Query())
            ->select($fields)
            ->from(['h' => $history])
            ->limit(0)
            ->createCommand($this->db);
        $reader = $command->query();
        try {
            $types = [];
            foreach ($fields as $index => $field) {
                $types[$field] = $command->pdoStatement->getColumnMeta($index)['native_type'] ?? null;
            }
            return $types;
        } finally {
            $reader->close();
        }
    }

    private static function pgArray(array $ids): string
    {
        return '{' . implode(',', array_map(
            static fn ($id) => '"' . addcslashes((string) $id, '"\\') . '"',
            $ids
        )) . '}';
    }

    private static function utcBound(string $column, ?string $type): Expression
    {
        if ($type === 'timestamptz') {
            return new Expression("$column AT TIME ZONE 'UTC'");
        }
        if ($type === 'date' || $type === 'timestamp') {
            return new Expression($column);
        }
        // A date or timestamp already represents a UTC wall-clock value.
        return new Expression("CASE WHEN pg_typeof($column) = 'timestamptz'::regtype " .
            "THEN CAST($column AS timestamptz) AT TIME ZONE 'UTC' ELSE CAST($column AS timestamp) END");
    }

    public function getData(string $from, string $to, string $groupBy = 'day'): array
    {
        $period = new DateFilter($from, $to, $groupBy);
        $history = $this->getHistoryQuery();
        $lines = $this->getLines($history);
        $series = [];
        foreach ($lines as $id => $title) {
            $series[$id] = ['id' => (string) $id, 'label' => (string) $title, 'data' => []];
        }

        $labels = [];
        if ($series === []) {
            $calendar = (new Query())
                ->select(['label' => new Expression("to_char(d.d, 'YYYY-MM-DD HH24:MI:SS')")])
                ->from(['d' => $this->getDateRangeQuery($period)])
                ->orderBy(['d.d' => SORT_ASC]);
            foreach ($calendar->column($this->db) as $label) {
                $labels[] = $this->formatLabel($label, $period);
            }
        } else {
            foreach ($this->buildQuery($history, $lines, $period)->all($this->db) as $row) {
                $label = $this->formatLabel($row['label'], $period);
                $labels[$label] = $label;
                $series[$row['lineId']]['data'][] = (int) $row['ct'];
            }
        }

        return ['labels' => array_values($labels), 'series' => array_values($series)];
    }

    protected function formatLabel(string $value, DateFilter $period): string
    {
        return in_array($period->groupBy, ['minute', 'hour'], true)
            ? substr($value, 0, 16) : substr($value, 0, 10);
    }
}
