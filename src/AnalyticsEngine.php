<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics;

use InvalidArgumentException;
use NPlus1\TemporalAnalytics\Contracts\AnalyticsSubjectInterface;
use NPlus1\TemporalAnalytics\Contracts\DataSourceInterface;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;

final class AnalyticsEngine
{
    private Connection $db;

    /** @var array<string, AnalyticsSubjectInterface> */
    private array $subjects = [];

    public function __construct(Connection $db, array $subjects = [])
    {
        if ($db->getDriverName() !== 'pgsql') {
            throw new InvalidArgumentException('PostgreSQL connection required.');
        }

        $this->db = $db;
        foreach ($subjects as $subject) {
            $this->register($subject);
        }
    }

    public function register(AnalyticsSubjectInterface $subject): void
    {
        $id = $subject->getId();
        if ($id === '' || isset($this->subjects[$id])) {
            throw new InvalidArgumentException('Empty or duplicate subject ID: ' . $id);
        }
        $this->subjects[$id] = $subject;
    }

    public function getSubjects(): array
    {
        return $this->subjects;
    }

    public function build(string $subjectId, string $sourceId, AnalyticsContext $context): array
    {
        $subject = $this->subjects[$subjectId] ?? null;
        if ($subject === null) {
            throw new InvalidArgumentException('Unknown subject: ' . $subjectId);
        }

        $source = $subject->getDataSources()[$sourceId] ?? null;
        if (!$source instanceof DataSourceInterface) {
            throw new InvalidArgumentException('Unknown data source: ' . $sourceId);
        }

        foreach ($context->getFilters() as $key => $value) {
            if (!array_key_exists($key, $subject->getFilters())) {
                throw new InvalidArgumentException('Unknown filter: ' . $key);
            }
        }

        return $this->calculate(
            $source->getLines($context, $this->db),
            fn(): Query => $source->getHistoryQuery($context, $this->db),
            $context
        );
    }

    /** @param callable(): Query $historyProvider */
    public function calculate(array $lines, callable $historyProvider, AnalyticsContext $context): array
    {
        $labels = $context->getDates();
        $series = [];
        foreach ($lines as $id => $label) {
            if ((string) $id === '' || !is_string($label)) {
                throw new InvalidArgumentException('Expected non-empty series IDs and string labels.');
            }
            $series[$id] = [
                'id' => (string) $id,
                'label' => $label,
                'data' => array_fill(0, count($labels), 0),
            ];
        }

        if ($series === []) {
            return ['labels' => $labels, 'series' => []];
        }

        $history = $historyProvider();
        $query = $this->buildQuery($history, array_keys($series), $context);
        foreach ($query->all($this->db) as $row) {
            $id = $row['lineId'];
            $series[$id]['data'][(int) $row['day_index']] = (int) $row['ct'];
        }

        return ['labels' => $labels, 'series' => array_values($series)];
    }

    /**
     * Daily distinct entity counts on a dense date × series grid.
     * Internal parameter names use the reserved :__ta_ prefix.
     */
    private function buildQuery(Query $history, array $lineIds, AnalyticsContext $context): Query
    {
        $calendar = (new Query())
            ->select(['d' => new Expression('ta_day::date')])
            ->from(new Expression(
                "generate_series(CAST(:__ta_from AS date)::timestamp, " .
                "CAST(:__ta_to AS date)::timestamp, interval '1 day') AS ta_day"
            ))
            ->addParams([
                ':__ta_from' => $context->getDateFrom(),
                ':__ta_to' => $context->getDateTo(),
            ]);

        // JSON parameter binding also permits arbitrary string category IDs.
        $lines = (new Query())
            ->select(['lineId' => new Expression('ta_line.value')])
            ->from(new Expression(
                'jsonb_array_elements_text(CAST(:__ta_lines AS jsonb)) AS ta_line(value)'
            ))
            ->addParams([
                ':__ta_lines' => json_encode(array_map('strval', $lineIds), JSON_THROW_ON_ERROR),
            ]);

        return (new Query())
            ->withQuery($calendar, 'ta_dates')
            ->withQuery($lines, 'ta_lines')
            ->withQuery($history, 'ta_history')
            ->select([
                'day_index' => new Expression('d.d - CAST(:__ta_origin AS date)'),
                'lineId' => 'l.lineId',
                'ct' => new Expression('count(distinct h."itemId")'),
            ])
            ->from(['d' => 'ta_dates'])
            ->join('CROSS JOIN', ['l' => 'ta_lines'])
            ->leftJoin(
                ['h' => 'ta_history'],
                'CAST(h."lineId" AS text) = l."lineId" AND d.d >= h.date_start ' .
                'AND (h.date_end IS NULL OR d.d <= h.date_end)'
            )
            ->groupBy(['d.d', 'l.lineId'])
            ->orderBy(['d.d' => SORT_ASC, 'l.lineId' => SORT_ASC])
            ->addParams([':__ta_origin' => $context->getDateFrom()]);
    }
}
