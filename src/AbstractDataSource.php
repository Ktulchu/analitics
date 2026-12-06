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
        return (new Query())
            ->select(['d' => new Expression('ta_point')])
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
        $lineQuery = (new Query())
            ->select(['lineId' => new Expression('ta_line.value')])
            ->from(new Expression('jsonb_array_elements_text(CAST(:__ta_lines AS jsonb)) AS ta_line(value)'))
            ->addParams([':__ta_lines' => json_encode(array_map('strval', array_keys($lines)), JSON_THROW_ON_ERROR)]);

        return (new Query())
            ->withQuery($this->getDateRangeQuery($period), 'ta_dates')
            ->withQuery($lineQuery, 'ta_lines')
            ->withQuery($history, 'ta_history')
            ->select([
                'label' => new Expression("to_char(d.d, 'YYYY-MM-DD HH24:MI:SS')"),
                'lineId' => 'l.lineId',
                'ct' => new Expression('count(distinct h."itemId")'),
            ])
            ->from(['d' => 'ta_dates'])
            ->join('CROSS JOIN', ['l' => 'ta_lines'])
            ->leftJoin(['h' => 'ta_history'],
                'CAST(h."lineId" AS text) = l."lineId" AND d.d >= ' . self::utcTimestamp('h.date_start') .
                ' AND (h.date_end IS NULL OR d.d <= ' . self::utcTimestamp('h.date_end') . ')')
            ->groupBy(['d.d', 'l.lineId'])
            ->orderBy(['d.d' => SORT_ASC, 'l.lineId' => SORT_ASC]);
    }

    private static function utcTimestamp(string $column): string
    {
        // A date or timestamp already represents a UTC wall-clock value.
        return "CASE WHEN pg_typeof($column) = 'timestamptz'::regtype " .
            "THEN CAST($column AS timestamptz) AT TIME ZONE 'UTC' ELSE CAST($column AS timestamp) END";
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
