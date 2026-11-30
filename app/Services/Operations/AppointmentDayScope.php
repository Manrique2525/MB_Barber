<?php

namespace App\Services\Operations;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class AppointmentDayScope
{
    public const ACTIVE_STATUSES = [
        Appointment::STATUS_PENDING,
        Appointment::STATUS_CONFIRMED,
        Appointment::STATUS_CHECKED_IN,
        Appointment::STATUS_IN_SERVICE,
    ];

    public const OVERDUE_STATUSES = [
        Appointment::STATUS_PENDING,
        Appointment::STATUS_CONFIRMED,
    ];

    public const LIVE_STATUSES = [
        Appointment::STATUS_CHECKED_IN,
        Appointment::STATUS_IN_SERVICE,
    ];

    public const TERMINAL_COLUMNS = [
        Appointment::STATUS_CANCELLED => 'cancelled_at_utc',
        Appointment::STATUS_COMPLETED => 'completed_at_utc',
        Appointment::STATUS_NO_SHOW => 'no_show_at_utc',
    ];

    public const TIME_WINDOWS = ['all', 'morning', 'afternoon', 'evening'];

    public const TIME_WINDOW_LABELS = [
        'all' => 'Todos los horarios',
        'morning' => 'Mañana (00:00–12:00)',
        'afternoon' => 'Tarde (12:00–18:00)',
        'evening' => 'Noche (18:00–24:00)',
    ];

    private const TIME_WINDOW_RANGES = [
        'morning' => ['00:00:00', '12:00:00'],
        'afternoon' => ['12:00:00', '18:00:00'],
        'evening' => ['18:00:00', '24:00:00'],
    ];

    public function __construct(
        private readonly TenantTimezoneResolver $timezoneResolver,
    ) {}

    /** @return list<string> */
    public function timezones(Tenant $tenant, string $tenantTimezone): array
    {
        $timezones = [$tenantTimezone];

        foreach (Branch::query()->where('tenant_id', $tenant->id)->pluck('timezone') as $timezone) {
            if ($timezone === null || $timezone === '') {
                continue;
            }

            $timezones[] = $this->safeTimezone((string) $timezone, $tenantTimezone);
        }

        foreach (Appointment::query()->where('tenant_id', $tenant->id)->distinct()->pluck('local_timezone') as $timezone) {
            $timezones[] = $this->safeTimezone((string) $timezone, $tenantTimezone);
        }

        return array_values(array_unique($timezones));
    }

    public function safeTimezone(string $timezone, string $fallback): string
    {
        try {
            return $this->timezoneResolver->assertValidTimezone($timezone);
        } catch (\InvalidArgumentException) {
            return $fallback;
        }
    }

    /** @param list<string> $timezones @return array<string, array{date: string, start: CarbonImmutable, end_exclusive: CarbonImmutable}> */
    public function dayBounds(string $date, array $timezones): array
    {
        $bounds = [];

        foreach ($timezones as $timezone) {
            $bounds[$timezone] = [
                'date' => $date,
                'start' => CarbonImmutable::parse($date.' 00:00:00', $timezone)->utc(),
                'end_exclusive' => CarbonImmutable::parse($date.' 00:00:00', $timezone)->addDay()->utc(),
            ];
        }

        return $bounds;
    }

    /** @param array<string, mixed> $filters */
    public function baseQuery(Tenant $tenant, array $filters, TenantContext $context): Builder
    {
        $query = Appointment::query()->where('appointments.tenant_id', $tenant->id);
        $branchId = $this->resolveId(Branch::class, (string) ($filters['branch'] ?? 'all'), $tenant);
        $barberId = $this->resolveId(Barber::class, (string) ($filters['barber'] ?? 'all'), $tenant);
        $appointmentId = $this->resolveId(Appointment::class, (string) ($filters['appointment'] ?? ''), $tenant);

        if ($branchId !== null) {
            $query->where('appointments.branch_id', $branchId);
        }

        if ($context->mustLimitToOwnBarber()) {
            $ownBarber = $context->ownBarber();
            $requestedBarber = (string) ($filters['barber'] ?? 'all');

            if ($ownBarber === null || ($requestedBarber !== 'all' && $requestedBarber !== $ownBarber->public_id)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('appointments.barber_id', $ownBarber->id);
            }
        } elseif ($barberId !== null) {
            $query->where('appointments.barber_id', $barberId);
        }

        if ($appointmentId !== null) {
            $query->where('appointments.id', $appointmentId);
        }

        return $query;
    }

    public function resolveId(string $modelClass, string $publicId, Tenant $tenant): ?int
    {
        if ($publicId === '' || $publicId === 'all') {
            return null;
        }

        $id = $modelClass::query()
            ->where('tenant_id', $tenant->id)
            ->where('public_id', $publicId)
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @param array<string, array{date: string, start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    public function applySection(Builder $query, string $section, array $bounds, CarbonImmutable $now): void
    {
        switch ($section) {
            case 'attention':
                $this->applyScheduleWindow($query, $bounds);
                $query->where(function (Builder $outer) use ($now): void {
                    $outer->whereIn('appointments.status', self::LIVE_STATUSES)
                        ->orWhere(function (Builder $late) use ($now): void {
                            $late->whereIn('appointments.status', self::OVERDUE_STATUSES)
                                ->where('appointments.start_at_utc', '<', $now);
                        });
                });
                break;
            case 'upcoming':
                $this->applyScheduleWindow($query, $bounds);
                $query->whereIn('appointments.status', self::OVERDUE_STATUSES)
                    ->where('appointments.start_at_utc', '>=', $now);
                break;
            case 'cancelled':
            case 'completed':
            case 'no_show':
                $query->where('appointments.status', $section)
                    ->whereNotNull('appointments.'.self::TERMINAL_COLUMNS[$section]);
                $this->applyEventWindow($query, $bounds, self::TERMINAL_COLUMNS[$section]);
                break;
            case 'all':
            default:
                $query->where(function (Builder $outer) use ($bounds): void {
                    $outer->where(function (Builder $active) use ($bounds): void {
                        $active->whereIn('appointments.status', self::ACTIVE_STATUSES);
                        $this->applyScheduleWindow($active, $bounds);
                    })->orWhere(function (Builder $terminal) use ($bounds): void {
                        $terminal->where(function (Builder $statuses): void {
                            foreach (self::TERMINAL_COLUMNS as $status => $column) {
                                $statuses->orWhere(function (Builder $one) use ($status, $column): void {
                                    $one->where('appointments.status', $status)
                                        ->whereNotNull('appointments.'.$column);
                                });
                            }
                        });
                        $this->applyAnyEventWindow($terminal, $bounds);
                    });
                });
                break;
        }
    }

    /** @param array<string, array{date: string, start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    public function applyScheduleWindow(Builder $query, array $bounds): void
    {
        $query->where(function (Builder $outer) use ($bounds): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where('appointments.start_at_utc', '>=', $range['start'])
                        ->where('appointments.start_at_utc', '<', $range['end_exclusive']);
                });
            }
        });
    }

    /** @param array<string, array{date: string, start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    public function applyEventWindow(Builder $query, array $bounds, string $column): void
    {
        $query->where(function (Builder $outer) use ($bounds, $column): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range, $column): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where('appointments.'.$column, '>=', $range['start'])
                        ->where('appointments.'.$column, '<', $range['end_exclusive']);
                });
            }
        });
    }

    /** @param array<string, array{date: string, start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    public function applyAnyEventWindow(Builder $query, array $bounds): void
    {
        $query->where(function (Builder $outer) use ($bounds): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where(function (Builder $events) use ($range): void {
                            foreach (self::TERMINAL_COLUMNS as $column) {
                                $events->orWhere(function (Builder $one) use ($column, $range): void {
                                    $one->where('appointments.'.$column, '>=', $range['start'])
                                        ->where('appointments.'.$column, '<', $range['end_exclusive']);
                                });
                            }
                        });
                });
            }
        });
    }

    /** @param array<string, array{date: string, start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    public function applyTimeWindow(Builder $query, string $window, array $bounds): void
    {
        $range = self::TIME_WINDOW_RANGES[$window] ?? null;

        if ($range === null) {
            return;
        }

        [$fromTime, $toTime] = $range;

        $query->where(function (Builder $outer) use ($bounds, $fromTime, $toTime): void {
            foreach ($bounds as $timezone => $day) {
                $from = CarbonImmutable::parse($day['date'].' '.$fromTime, $timezone)->utc();
                $to = CarbonImmutable::parse($day['date'].' '.$toTime, $timezone)->utc();

                $outer->orWhere(function (Builder $inner) use ($timezone, $from, $to): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where('appointments.start_at_utc', '>=', $from)
                        ->where('appointments.start_at_utc', '<', $to);
                });
            }
        });
    }

    /** @return array{date: string, time: string} */
    public function localMoment(CarbonImmutable $moment, string $timezone): array
    {
        $local = $this->timezoneResolver->toLocal($moment, $timezone);

        return [
            'date' => $local->toDateString(),
            'time' => $local->format('H:i'),
        ];
    }
}
