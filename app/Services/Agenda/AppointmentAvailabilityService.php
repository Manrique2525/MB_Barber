<?php

namespace App\Services\Agenda;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AppointmentAvailabilityService
{
    /** @var list<string> */
    private const BLOCKING_STATUSES = [
        Appointment::STATUS_PENDING,
        Appointment::STATUS_CONFIRMED,
        Appointment::STATUS_CHECKED_IN,
        Appointment::STATUS_IN_SERVICE,
    ];

    public function __construct(
        private readonly TenantTimezoneResolver $timezoneResolver,
        private readonly BookingSettingsResolver $settingsResolver,
        private readonly ServiceDurationCalculator $durationCalculator,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * @param  list<int|string>  $serviceIds
     * @return array<string, mixed>
     */
    public function availabilityForBranch(Branch $branch, string $date, array $serviceIds, ?Barber $barber = null): array
    {
        $tenant = $this->tenant();
        $this->assertBranch($branch, $tenant);
        $barber = $this->resolveAuthorizedBarber($barber, $tenant);
        if ($barber !== null) {
            $this->assertBarber($barber, $tenant);
        }

        $timezone = $this->timezoneResolver->resolve($tenant, $branch);
        $date = $this->normalizeDate($date);
        $settings = $this->settingsResolver->resolve($tenant, $branch);
        $services = $this->resolveServices($serviceIds, $tenant->id);
        $summary = $this->durationCalculator->summarize($services);

        $barbers = $barber !== null
            ? collect([$barber])
            : Barber::query()->where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('first_name')->get();

        $results = [];
        foreach ($barbers as $candidate) {
            $results[] = $this->availabilityForBarber($candidate, $branch, $date, $timezone, $settings, $summary);
        }

        return [
            'date' => $date,
            'timezone' => $timezone,
            'branch' => ['public_id' => $branch->public_id, 'name' => $branch->name],
            'settings' => $this->publicSettings($settings),
            'service_summary' => $summary,
            'barbers' => $results,
        ];
    }

    /** @param array<string,mixed> $settings @param array<string,mixed> $summary @return array<string,mixed> */
    private function availabilityForBarber(Barber $barber, Branch $branch, string $date, string $timezone, array $settings, array $summary): array
    {
        $windows = $this->scheduleWindows($barber, $branch, $date, $timezone, (bool) $settings['allow_midnight_crossing']);
        $timeOffs = $this->timeOffIntervals($barber, $branch, $date, $timezone);
        $appointments = $this->appointmentIntervals($barber, $date, $timezone);
        $now = CarbonImmutable::now('UTC');
        $minStartUtc = $now->addMinutes((int) $settings['min_booking_notice_minutes']);
        $maxDate = $this->timezoneResolver->toLocal($now, $timezone)->startOfDay()->addDays((int) $settings['max_booking_horizon_days'])->toDateString();

        $slots = [];
        $slotInterval = max(1, (int) $settings['slot_interval_minutes']);
        $duration = (int) $summary['total_duration_minutes'];
        $bufferBefore = (int) $summary['buffer_before_minutes'];
        $bufferAfter = (int) $summary['buffer_after_minutes'];
        $occupiedDuration = $bufferBefore + $duration + $bufferAfter;
        $dateAllowed = $date <= $maxDate;

        foreach ($windows as $window) {
            for ($cursor = $window['start']; $cursor->addMinutes($duration)->lessThanOrEqualTo($window['end']); $cursor = $cursor->addMinutes($slotInterval)) {
                $serviceStart = $cursor;
                $serviceEnd = $serviceStart->addMinutes($duration);
                $occupiedStart = $serviceStart->subMinutes($bufferBefore);
                $occupiedEnd = $serviceEnd->addMinutes($bufferAfter);

                if ($occupiedStart->lessThan($window['start']) || $occupiedEnd->greaterThan($window['end'])) {
                    continue;
                }
                if (! $dateAllowed) {
                    continue;
                }
                if ($serviceStart->lessThan($minStartUtc)) {
                    continue;
                }
                if ($this->overlapsAny($occupiedStart, $occupiedEnd, $timeOffs)) {
                    continue;
                }
                if ($this->overlapsAny($occupiedStart, $occupiedEnd, $appointments)) {
                    continue;
                }

                $slots[] = [
                    'start_at_utc' => $serviceStart->toIso8601String(),
                    'end_at_utc' => $serviceEnd->toIso8601String(),
                    'occupied_start_at_utc' => $occupiedStart->toIso8601String(),
                    'occupied_end_at_utc' => $occupiedEnd->toIso8601String(),
                    'start_local' => $this->timezoneResolver->toLocal($serviceStart, $timezone)->format('H:i'),
                    'end_local' => $this->timezoneResolver->toLocal($serviceEnd, $timezone)->format('H:i'),
                ];
            }
        }

        usort($slots, fn ($a, $b) => strcmp($a['start_at_utc'], $b['start_at_utc']));
        $slots = array_values(array_unique($slots, SORT_REGULAR));

        return [
            'public_id' => $barber->public_id,
            'name' => $barber->full_name,
            'slots' => $slots,
        ];
    }

    /** @return list<array{start:CarbonImmutable,end:CarbonImmutable}> */
    private function scheduleWindows(Barber $barber, Branch $branch, string $date, string $timezone, bool $allowMidnight): array
    {
        $day = (int) CarbonImmutable::createFromFormat('Y-m-d', $date, $timezone)->isoWeekday();
        $previousDate = CarbonImmutable::createFromFormat('Y-m-d', $date, $timezone)->subDay()->toDateString();
        $previousDay = (int) CarbonImmutable::createFromFormat('Y-m-d', $previousDate, $timezone)->isoWeekday();

        $schedules = BarberSchedule::query()
            ->where('tenant_id', $barber->tenant_id)
            ->where('barber_id', $barber->id)
            ->where('branch_id', $branch->id)
            ->where('is_active', true)
            ->whereIn('day_of_week', [$day, $previousDay])
            ->get();

        $windows = [];
        foreach ($schedules as $schedule) {
            if (! $this->isEffectiveOnDate($schedule, $date, $previousDate)) {
                continue;
            }
            if ((int) $schedule->day_of_week === $day) {
                $start = $this->localToUtc($date.' '.$schedule->start_time_local, $timezone);
                if ($schedule->crosses_midnight && $allowMidnight) {
                    $end = $this->localToUtc(CarbonImmutable::createFromFormat('Y-m-d', $date, $timezone)->addDay()->toDateString().' '.$schedule->end_time_local, $timezone);
                } else {
                    $end = $this->localToUtc($date.' '.$schedule->end_time_local, $timezone);
                }
                if ($end->greaterThan($start)) {
                    $windows[] = ['start' => $start, 'end' => $end];
                }
            }
            if ($allowMidnight && $schedule->crosses_midnight && (int) $schedule->day_of_week === $previousDay) {
                $start = $this->localToUtc($previousDate.' '.$schedule->start_time_local, $timezone);
                $end = $this->localToUtc($date.' '.$schedule->end_time_local, $timezone);
                if ($end->greaterThan($start)) {
                    $windows[] = ['start' => $start, 'end' => $end];
                }
            }
        }

        return $this->mergeIntervals($windows);
    }

    private function isEffectiveOnDate(BarberSchedule $schedule, string $date, string $previousDate): bool
    {
        $from = $schedule->effective_from?->toDateString();
        $until = $schedule->effective_until?->toDateString();
        $candidates = [(int) $schedule->day_of_week === (int) CarbonImmutable::parse($date)->isoWeekday() ? $date : $previousDate];
        foreach ($candidates as $candidate) {
            if ($from !== null && $candidate < $from) {
                continue;
            }
            if ($until !== null && $candidate > $until) {
                continue;
            }

            return true;
        }

        return false;
    }

    /** @return list<array{start:CarbonImmutable,end:CarbonImmutable}> */
    private function timeOffIntervals(Barber $barber, Branch $branch, string $date, string $timezone): array
    {
        $dayStart = $this->localToUtc($date.' 00:00:00', $timezone);
        $dayEnd = $this->localToUtc(CarbonImmutable::parse($date, $timezone)->addDay()->toDateString().' 00:00:00', $timezone);

        return BarberTimeOff::query()
            ->where('tenant_id', $barber->tenant_id)
            ->where('barber_id', $barber->id)
            ->where(function ($query) use ($branch): void {
                $query->where('branch_id', $branch->id)
                    ->orWhereNull('branch_id');
            })
            ->where('start_at_utc', '<', $dayEnd)
            ->where('end_at_utc', '>', $dayStart)
            ->get()
            ->map(fn (BarberTimeOff $t) => ['start' => CarbonImmutable::parse($t->start_at_utc)->utc(), 'end' => CarbonImmutable::parse($t->end_at_utc)->utc()])
            ->all();
    }

    /** @return list<array{start:CarbonImmutable,end:CarbonImmutable}> */
    private function appointmentIntervals(Barber $barber, string $date, string $timezone): array
    {
        $dayStart = $this->localToUtc($date.' 00:00:00', $timezone)->subDay();
        $dayEnd = $this->localToUtc(CarbonImmutable::parse($date, $timezone)->addDay()->toDateString().' 00:00:00', $timezone)->addDay();

        return Appointment::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $barber->tenant_id)
            ->where('barber_id', $barber->id)
            ->whereIn('status', self::BLOCKING_STATUSES)
            ->where('occupied_start_at_utc', '<', $dayEnd)
            ->where('occupied_end_at_utc', '>', $dayStart)
            ->get()
            ->map(fn (Appointment $a) => ['start' => CarbonImmutable::parse($a->occupied_start_at_utc)->utc(), 'end' => CarbonImmutable::parse($a->occupied_end_at_utc)->utc()])
            ->all();
    }

    /** @param list<array{start:CarbonImmutable,end:CarbonImmutable}> $intervals */
    private function overlapsAny(CarbonImmutable $start, CarbonImmutable $end, array $intervals): bool
    {
        foreach ($intervals as $interval) {
            if ($start->lessThan($interval['end']) && $end->greaterThan($interval['start'])) {
                return true;
            }
        }

        return false;
    }

    /** @param list<array{start:CarbonImmutable,end:CarbonImmutable}> $intervals @return list<array{start:CarbonImmutable,end:CarbonImmutable}> */
    private function mergeIntervals(array $intervals): array
    {
        usort($intervals, fn ($a, $b) => $a['start'] <=> $b['start']);
        $merged = [];
        foreach ($intervals as $interval) {
            if ($merged === []) {
                $merged[] = $interval;

                continue;
            }
            $last = count($merged) - 1;
            if ($interval['start']->lessThanOrEqualTo($merged[$last]['end'])) {
                if ($interval['end']->greaterThan($merged[$last]['end'])) {
                    $merged[$last]['end'] = $interval['end'];
                }
            } else {
                $merged[] = $interval;
            }
        }

        return $merged;
    }

    /** @param list<int|string> $serviceIds @return Collection<int, Service> */
    private function resolveServices(array $serviceIds, int $tenantId): Collection
    {
        $ids = collect($serviceIds)->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v) => (int) $v)->unique()->values();
        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['service_ids' => 'Debe seleccionar al menos un servicio.']);
        }
        $services = Service::query()->where('tenant_id', $tenantId)->whereIn('id', $ids->all())->where('is_active', true)->get();
        if ($services->count() !== $ids->count()) {
            throw ValidationException::withMessages(['service_ids' => 'Uno o más servicios no son válidos o no están activos.']);
        }

        return $ids->map(fn ($id) => $services->firstWhere('id', $id))->filter()->values();
    }

    private function localToUtc(string $localDateTime, string $timezone): CarbonImmutable
    {
        try {
            return $this->timezoneResolver->toUtc($localDateTime, $timezone);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'date' => 'La fecha solicitada no puede resolverse de forma segura con los horarios locales configurados en la zona horaria efectiva.',
            ]);
        }
    }

    private function normalizeDate(string $date): string
    {
        $date = trim($date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw ValidationException::withMessages(['date' => 'La fecha debe tener formato YYYY-MM-DD.']);
        }
        [$y,$m,$d] = array_map('intval', explode('-', $date));
        if (! checkdate($m, $d, $y)) {
            throw ValidationException::withMessages(['date' => 'La fecha indicada no es válida.']);
        }

        return $date;
    }

    /** @param array<string,mixed> $settings @return array<string,mixed> */
    private function publicSettings(array $settings): array
    {
        return [
            'slot_interval_minutes' => $settings['slot_interval_minutes'],
            'min_booking_notice_minutes' => $settings['min_booking_notice_minutes'],
            'max_booking_horizon_days' => $settings['max_booking_horizon_days'],
            'cancellation_window_minutes' => $settings['cancellation_window_minutes'],
            'no_show_tolerance_minutes' => $settings['no_show_tolerance_minutes'],
            'allow_midnight_crossing' => $settings['allow_midnight_crossing'],
        ];
    }

    private function tenant(): Tenant
    {
        $tenant = $this->tenantContext->tenant();
        if ($tenant === null) {
            throw ValidationException::withMessages(['tenant' => 'No hay contexto de tenant activo.']);
        }

        return $tenant;
    }

    private function assertBranch(Branch $branch, Tenant $tenant): void
    {
        if ((int) $branch->tenant_id !== (int) $tenant->id) {
            abort(404);
        }
    }

    private function resolveAuthorizedBarber(?Barber $barber, Tenant $tenant): ?Barber
    {
        if (! $this->tenantContext->mustLimitToOwnBarber()) {
            return $barber;
        }

        $own = $this->tenantContext->ownBarber();
        if ($own === null || (int) $own->tenant_id !== (int) $tenant->id) {
            abort(403, 'No tienes un barbero vinculado a tu membresía.');
        }

        if ($barber !== null && (int) $barber->id !== (int) $own->id) {
            abort(403, 'No puedes consultar la disponibilidad de otro barbero.');
        }

        return $own;
    }

    private function assertBarber(Barber $barber, Tenant $tenant): void
    {
        if ((int) $barber->tenant_id !== (int) $tenant->id) {
            abort(404);
        }
    }
}
