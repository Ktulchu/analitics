<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics\Contracts;

use yii\db\Query;

interface IndicatorInterface
{
    public function getTitle(): string;

    /**
     * Return a fresh query projecting itemId, date_start and date_end.
     * Dates are inclusive PostgreSQL dates; null date_end is open-ended.
     * The indicator owns business conditions and access restrictions.
     */
    public function getHistory(): Query;
}
