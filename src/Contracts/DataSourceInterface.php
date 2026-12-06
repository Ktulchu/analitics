<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics\Contracts;

use NPlus1\TemporalAnalytics\AnalyticsContext;
use yii\db\Connection;
use yii\db\Query;

interface DataSourceInterface
{
    public function getTitle(): string;

    /** @return array<int|string, string> Series ID => label. */
    public function getLines(AnalyticsContext $context, Connection $db): array;

    /**
     * Return a query with itemId, lineId, date_start and date_end columns.
     * Dates are inclusive PostgreSQL dates; null date_end is open-ended.
     * Apply subject-specific filters and access restrictions in this query.
     * Do not interpolate untrusted values or identifiers into SQL.
     */
    public function getHistoryQuery(AnalyticsContext $context, Connection $db): Query;
}
