<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics\Example;

use NPlus1\TemporalAnalytics\Contracts\IndicatorInterface;
use yii\db\Query;

/** Synthetic example; table and authorization belong to the host application. */
final class ExclusiveContracts implements IndicatorInterface
{
    public function getTitle(): string
    {
        return 'Exclusive contracts';
    }

    public function getHistory(): Query
    {
        return (new Query())
            ->select(['itemId' => 'id', 'date_start' => 'started_on', 'date_end' => 'ended_on'])
            ->from('example_contracts')
            ->where(['kind' => 'exclusive']);
    }
}
