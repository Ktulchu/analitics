<?php
declare(strict_types=1);

namespace NPlus1\TemporalAnalytics;

use InvalidArgumentException;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;

class DataSource extends AbstractDataSource
{
    protected array $config;

    public function __construct(array $config, ?Connection $db = null)
    {
        parent::__construct($db);
        $this->config = $config;
        if (!isset($config['title']) || !is_string($config['title'])) {
            throw new InvalidArgumentException('A title is required.');
        }
    }

    public function getTitle(): string
    {
        return $this->config['title'];
    }

    protected function getHistoryQuery(): Query
    {
        $fields = $this->config['fields'] ?? [];
        $table = $this->config['table'] ?? null;
        if (!is_string($table) || $table === '') {
            throw new InvalidArgumentException('A table is required.');
        }
        $select = [];
        foreach (['itemId', 'lineId', 'date_start', 'date_end'] as $field) {
            $value = $fields[$field] ?? null;
            if (!is_string($value) && !$value instanceof Expression) {
                throw new InvalidArgumentException('Missing or invalid field: ' . $field);
            }
            // Trusted application configuration: SQL expressions are allowed.
            $select[$field] = is_string($value) ? new Expression($value) : $value;
        }
        return (new Query())->select($select)->from(['t' => $table])
            ->where($this->config['where'] ?? []);
    }

    protected function getLines(Query $history): array
    {
        if (isset($this->config['lines'])) {
            return $this->config['lines'];
        }
        $line = $history->select['lineId'] ?? null;
        if ($line instanceof Expression && empty($history->union)) {
            $literal = $line->expression;
            if ($literal === (string) (int) $literal) {
                return [$literal => $this->getTitle()];
            }
        }
        $ids = (new Query())->select(['lineId' => 'h.lineId'])->distinct()
            ->from(['h' => $history])->where(['not', ['h.lineId' => null]])
            ->orderBy(['h.lineId' => SORT_ASC])->column($this->db);
        $lines = [];
        foreach ($ids as $id) {
            $lines[$id] = count($ids) === 1 ? $this->getTitle() : (string) $id;
        }
        return $lines;
    }
}
