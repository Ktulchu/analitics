<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics;

use InvalidArgumentException;
use NPlus1\TemporalAnalytics\Contracts\IndicatorInterface;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;

/** Experimental single-indicator facade; no inheritance or widget. */
final class DataSource
{
    private AnalyticsEngine $engine;

    public function __construct(
        Connection $db,
        private IndicatorInterface $indicator
    ) {
        $this->engine = new AnalyticsEngine($db);
    }

    public function getData(AnalyticsContext $context): array
    {
        if ($context->getFilters() !== []) {
            throw new InvalidArgumentException(
                'Generic filters are not implemented for indicators; apply domain conditions inside getHistory().'
            );
        }

        return $this->engine->calculate(
            [1 => $this->indicator->getTitle()],
            fn(): Query => (new Query())
                ->select(['h.itemId', 'h.date_start', 'h.date_end'])
                ->addSelect(['lineId' => new Expression('1')])
                ->from(['h' => $this->indicator->getHistory()]),
            $context
        );
    }
}
