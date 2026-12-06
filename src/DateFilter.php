<?php
declare(strict_types=1);

namespace NPlus1\TemporalAnalytics;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class DateFilter
{
    public DateTimeImmutable $from;
    public DateTimeImmutable $to;
    public string $groupBy;

    public function __construct(string $from, string $to, string $groupBy = 'day')
    {
        if (!in_array($groupBy, ['minute', 'hour', 'day', 'month', 'quarter'], true)) {
            throw new InvalidArgumentException('Unsupported time grouping.');
        }
        $this->from = self::parse($from);
        $this->to = self::parse($to);
        if ($this->from > $this->to) {
            throw new InvalidArgumentException('Invalid period.');
        }
        $this->groupBy = $groupBy;
    }

    private static function parse(string $value): DateTimeImmutable
    {
        if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}(?: [0-9]{2}:[0-9]{2}(?::[0-9]{2})?)?\z/', $value)) {
            throw new InvalidArgumentException('Expected ISO date or local timestamp (UTC).');
        }
        foreach (['Y-m-d', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
            if ($date !== false && $date->format($format) === $value && (int) $date->format('Y') > 0) {
                return $date;
            }
        }
        throw new InvalidArgumentException('Expected ISO date or local timestamp (UTC).');
    }

    public function step(): string
    {
        return $this->groupBy === 'quarter' ? '3 months' : '1 ' . $this->groupBy;
    }
}
