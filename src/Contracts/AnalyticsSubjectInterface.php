<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics\Contracts;

interface AnalyticsSubjectInterface
{
    public function getId(): string;

    public function getTitle(): string;

    /** @return array<string, DataSourceInterface> Sources keyed by report ID. */
    public function getDataSources(): array;

    /** @return array<string, string> Supported filter IDs and display labels. */
    public function getFilters(): array;
}
