<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics\Example;

use InvalidArgumentException;
use NPlus1\TemporalAnalytics\AnalyticsContext;
use NPlus1\TemporalAnalytics\Contracts\DataSourceInterface;
use yii\db\Connection;
use yii\db\Expression;
use yii\db\Query;

/**
 * Synthetic example: daily end-of-day order state from event history.
 * An order may change state multiple times per day; only the last state counts.
 */
final class OrderStatusSource implements DataSourceInterface
{
    public function getTitle(): string
    {
        return 'Order status';
    }

    public function getLines(AnalyticsContext $context, Connection $db): array
    {
        return ['new' => 'New', 'paid' => 'Paid', 'closed' => 'Closed'];
    }

    public function getHistoryQuery(AnalyticsContext $context, Connection $db): Query
    {
        $events = (new Query())
            ->select([
                'e.order_id',
                'e.status',
                'date_start' => new Expression('e.changed_at::date'),
                'next_date' => new Expression(
                    '(lead(e.changed_at) over (partition by e.order_id order by e.changed_at, e.id))::date'
                ),
            ])
            ->from(['e' => 'example_order_events'])
            ->innerJoin(['o' => 'example_orders'], 'o.id = e.order_id');

        $filters = $context->getFilters();
        if (array_key_exists('departmentId', $filters)) {
            $id = $filters['departmentId'];
            if (!is_int($id) || $id <= 0) {
                throw new InvalidArgumentException('departmentId must be a positive integer.');
            }
            $events->andWhere(['o.department_id' => $id]);
        }

        // Do not filter by requested date or status before LEAD: earlier events
        // may define state at the beginning of the requested period.
        return (new Query())
            ->withQuery($events, 'order_events')
            ->select([
                'itemId' => 'order_id',
                'lineId' => 'status',
                'date_start',
                'date_end' => new Expression('next_date - 1'),
            ])
            ->from('order_events');
    }
}
