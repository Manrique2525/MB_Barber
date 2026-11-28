<?php

namespace App\Services\Executive;

use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final readonly class ExecutivePeriod
{
    private CarbonImmutable $from;

    private CarbonImmutable $to;

    private string $tenantTimezone;

    private int $days;

    public function __construct(
        private Tenant $tenant,
        private array $filters,
        private TenantTimezoneResolver $timezoneResolver,
    ) {
        $this->tenantTimezone = $this->timezoneResolver->resolve($tenant);
        $this->from = CarbonImmutable::parse((string) $filters['date_from'], 'UTC')->startOfDay();
        $this->to = CarbonImmutable::parse((string) $filters['date_to'], 'UTC')->startOfDay();
        $this->days = (int) $this->from->diffInDays($this->to) + 1;
    }

    public function from(): string
    {
        return $this->from->toDateString();
    }

    public function to(): string
    {
        return $this->to->toDateString();
    }

    public function days(): int
    {
        return $this->days;
    }

    public function tenantTimezone(): string
    {
        return $this->tenantTimezone;
    }

    public function dateRange(bool $previous = false): array
    {
        $from = $previous ? $this->from->subDays($this->days) : $this->from;
        $to = $previous ? $this->to->subDays($this->days) : $this->to;

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ];
    }

    public function tenantBounds(bool $previous = false): array
    {
        $range = $this->dateRange($previous);

        return $this->localDayBounds($range['from'], $range['to'], $this->tenantTimezone);
    }

    /** @param list<string> $timezones */
    public function appointmentBounds(array $timezones, bool $previous = false): array
    {
        if ($timezones === []) {
            $timezones = [$this->tenantTimezone];
        }

        $range = $this->dateRange($previous);
        $bounds = [];

        foreach (array_values(array_unique($timezones)) as $timezone) {
            try {
                $timezone = $this->timezoneResolver->assertValidTimezone((string) $timezone);
            } catch (InvalidArgumentException) {
                $timezone = $this->tenantTimezone;
            }

            $bounds[$timezone] = $this->localDayBounds($range['from'], $range['to'], $timezone);
        }

        return $bounds;
    }

    public function localDate(CarbonInterface|string $utcDateTime, string $timezone): string
    {
        return $this->timezoneResolver->localDateAt($utcDateTime, $timezone);
    }

    public function localTime(CarbonInterface|string $utcDateTime, string $timezone): string
    {
        return $this->timezoneResolver->toLocal($utcDateTime, $timezone)->format('H:i');
    }

    public function granularity(): string
    {
        if ($this->days <= 31) {
            return 'day';
        }

        return $this->days <= 120 ? 'week' : 'month';
    }

    public function bucket(string $localDate): array
    {
        $date = CarbonImmutable::parse($localDate, $this->tenantTimezone)->startOfDay();

        return match ($this->granularity()) {
            'week' => [
                'key' => $date->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
                'label' => 'semana '.$date->week,
            ],
            'month' => [
                'key' => $date->format('Y-m'),
                'label' => $this->monthLabel((int) $date->month).' '.$date->year,
            ],
            default => [
                'key' => $date->toDateString(),
                'label' => $date->day.' '.$this->monthLabel((int) $date->month),
            ],
        };
    }

    public function bucketKeys(): array
    {
        $keys = [];
        $cursor = $this->from;

        while ($cursor->lessThanOrEqualTo($this->to)) {
            $bucket = $this->bucket($cursor->toDateString());
            $keys[$bucket['key']] = $bucket['label'];
            $cursor = $cursor->addDay();
        }

        return $keys;
    }

    public function monthLabel(int $month): string
    {
        $labels = [
            1 => 'ene',
            2 => 'feb',
            3 => 'mar',
            4 => 'abr',
            5 => 'may',
            6 => 'jun',
            7 => 'jul',
            8 => 'ago',
            9 => 'sep',
            10 => 'oct',
            11 => 'nov',
            12 => 'dic',
        ];

        return $labels[$month] ?? (string) $month;
    }

    private function localDayBounds(string $from, string $to, string $timezone): array
    {
        $start = CarbonImmutable::parse($from.' 00:00:00', $timezone)->utc();
        $endExclusive = CarbonImmutable::parse($to.' 00:00:00', $timezone)->addDay()->utc();

        return [
            'start' => $start,
            'end_exclusive' => $endExclusive,
        ];
    }
}
