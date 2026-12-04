<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics\Example;

use NPlus1\TemporalAnalytics\Contracts\AnalyticsSubjectInterface;

final class OrderSubject implements AnalyticsSubjectInterface
{
    public function getId(): string
    {
        return 'orders';
    }

    public function getTitle(): string
    {
        return 'Orders';
    }

    public function getDataSources(): array
    {
        return ['status' => new OrderStatusSource()];
    }

    public function getFilters(): array
    {
        return ['departmentId' => 'Department'];
    }
}
