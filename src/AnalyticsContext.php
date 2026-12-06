<?php

declare(strict_types=1);

namespace NPlus1\TemporalAnalytics;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class AnalyticsContext
{
    private DateTimeImmutable $from;
    private DateTimeImmutable $to;
    private array $filters;

    public function __construct(string $dateFrom, string $dateTo, array $filters = [])
    {
        $this->from = self::parseDate($dateFrom);
        $this->to = self::parseDate($dateTo);
        if ($this->from > $this->to) {
            throw new InvalidArgumentException('dateFrom must not exceed dateTo.');
        }
        $this->filters = $filters;
    }

    private static function parseDate(string $value): DateTimeImmutable
    {
        if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            throw new InvalidArgumentException('Expected a valid YYYY-MM-DD date.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $value || (int) $date->format('Y') < 1) {
            throw new InvalidArgumentException('Expected a valid YYYY-MM-DD date.');
        }
        return $date;
    }

    public function getDateFrom(): string
    {
        return $this->from->format('Y-m-d');
    }

    public function getDateTo(): string
    {
        return $this->to->format('Y-m-d');
    }

    public function getFilters(): array
    {
        return $this->filters;
    }

    /** @return string[] */
    public function getDates(): array
    {
        $dates = [];
        for ($date = $this->from; $date <= $this->to; $date = $date->modify('+1 day')) {
            $dates[] = $date->format('Y-m-d');
        }
        return $dates;
    }
}
