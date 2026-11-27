<?php

namespace App\Services\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BarberScheduleService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly BookingSettingsResolver $settingsResolver,
    ) {}

    /** @return Collection<int, BarberSchedule> */
    public function forBarber(Barber $barber): Collection
    {
        $this->assertBarber($barber);

        return BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time_local')
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function create(Barber $barber, array $data): BarberSchedule
    {
        $this->assertBarber($barber);
        $payload = $this->normalize($barber, $data);
        $this->assertNoOverlap($barber, $payload);

        $schedule = BarberSchedule::query()->create($payload);

        AuditLogger::log('barber_schedule.created', 'barber_schedules', 'success', auditable: $schedule, context: [
            'barber_public_id' => $barber->public_id,
            'day_of_week' => $schedule->day_of_week,
        ]);

        return $schedule;
    }

    /** @param array<string, mixed> $data */
    public function update(BarberSchedule $schedule, array $data): BarberSchedule
    {
        $barber = $schedule->barber()->withoutGlobalScope('tenant')->firstOrFail();
        $this->assertBarber($barber);
        $payload = $this->normalize($barber, array_merge($schedule->only([
            'branch_id', 'day_of_week', 'start_time_local', 'end_time_local', 'crosses_midnight', 'is_active', 'effective_from', 'effective_until',
        ]), $data));
        $this->assertNoOverlap($barber, $payload, $schedule->id);

        $schedule->fill($payload);
        $schedule->save();

        AuditLogger::log('barber_schedule.updated', 'barber_schedules', 'success', auditable: $schedule, context: [
            'barber_public_id' => $barber->public_id,
            'day_of_week' => $schedule->day_of_week,
        ]);

        return $schedule;
    }

    public function delete(BarberSchedule $schedule): void
    {
        $barber = $schedule->barber()->withoutGlobalScope('tenant')->firstOrFail();
        $this->assertBarber($barber);

        AuditLogger::log('barber_schedule.deleted', 'barber_schedules', 'success', auditable: $schedule, context: [
            'barber_public_id' => $barber->public_id,
            'day_of_week' => $schedule->day_of_week,
        ]);

        $schedule->delete();
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalize(Barber $barber, array $data): array
    {
        $tenantId = $this->tenantId();
        $branchPublicId = (string) ($data['branch_public_id'] ?? '');
        $branch = $branchPublicId !== ''
            ? Branch::query()->where('tenant_id', $tenantId)->where('public_id', $branchPublicId)->first()
            : null;
        if ($branch === null && array_key_exists('branch_id', $data)) {
            $branch = Branch::query()->where('tenant_id', $tenantId)->find((int) $data['branch_id']);
        }
        if ($branch === null) {
            throw ValidationException::withMessages(['branch_public_id' => 'La sucursal seleccionada no es válida para este espacio.']);
        }
        $day = (int) ($data['day_of_week'] ?? 0);
        if ($day < 1 || $day > 7) {
            throw ValidationException::withMessages(['day_of_week' => 'El día de la semana debe estar entre 1 (lunes) y 7 (domingo).']);
        }

        $start = $this->normalizeTime((string) ($data['start_time_local'] ?? ''), 'start_time_local');
        $end = $this->normalizeTime((string) ($data['end_time_local'] ?? ''), 'end_time_local');
        $crosses = filter_var($data['crosses_midnight'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $allowMidnight = (bool) $this->settingsResolver->resolve(null, $branch)['allow_midnight_crossing'];

        if ($crosses && ! $allowMidnight) {
            throw ValidationException::withMessages(['crosses_midnight' => 'El cruce de medianoche está desactivado en la configuración de reservaciones.']);
        }

        if (! $crosses && $this->minutes($end) <= $this->minutes($start)) {
            throw ValidationException::withMessages(['end_time_local' => 'La hora de fin debe ser posterior a la hora de inicio.']);
        }
        if ($crosses && $this->minutes($end) === $this->minutes($start)) {
            throw ValidationException::withMessages(['end_time_local' => 'La hora de fin no puede ser igual a la hora de inicio.']);
        }

        $effectiveFrom = $data['effective_from'] ?? null;
        $effectiveUntil = $data['effective_until'] ?? null;
        if ($effectiveFrom && $effectiveUntil && $effectiveUntil < $effectiveFrom) {
            throw ValidationException::withMessages(['effective_until' => 'La fecha de fin de vigencia debe ser posterior o igual a la fecha de inicio.']);
        }

        return [
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'day_of_week' => $day,
            'start_time_local' => $start,
            'end_time_local' => $end,
            'crosses_midnight' => $crosses,
            'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'effective_from' => $effectiveFrom ?: null,
            'effective_until' => $effectiveUntil ?: null,
        ];
    }

    /** @param array<string, mixed> $payload */
    private function assertNoOverlap(Barber $barber, array $payload, ?int $ignoreId = null): void
    {
        $newRanges = $this->rangesForPayload($payload);
        $query = BarberSchedule::query()
            ->where('barber_id', $barber->id)
            ->where('day_of_week', $payload['day_of_week'])
            ->where('branch_id', $payload['branch_id'])
            ->where('is_active', true);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        foreach ($query->get() as $existing) {
            if (! $this->effectiveRangesOverlap($payload, $existing)) {
                continue;
            }
            foreach ($newRanges as $new) {
                foreach ($this->rangesForModel($existing) as $old) {
                    if ($new['start'] < $old['end'] && $new['end'] > $old['start']) {
                        throw ValidationException::withMessages(['start_time_local' => 'El horario se superpone con otro intervalo activo del barbero en la misma sucursal.']);
                    }
                }
            }
        }
    }

    /** @param array<string, mixed> $payload @return list<array{start:int,end:int}> */
    private function rangesForPayload(array $payload): array
    {
        return $this->ranges((string) $payload['start_time_local'], (string) $payload['end_time_local'], (bool) $payload['crosses_midnight']);
    }

    /** @return list<array{start:int,end:int}> */
    private function rangesForModel(BarberSchedule $schedule): array
    {
        return $this->ranges((string) $schedule->start_time_local, (string) $schedule->end_time_local, (bool) $schedule->crosses_midnight);
    }

    /** @return list<array{start:int,end:int}> */
    private function ranges(string $start, string $end, bool $crosses): array
    {
        $s = $this->minutes($start);
        $e = $this->minutes($end);
        if ($crosses) {
            return [['start' => $s, 'end' => 1440], ['start' => 0, 'end' => $e]];
        }

        return [['start' => $s, 'end' => $e]];
    }

    /** @param array<string, mixed> $payload */
    private function effectiveRangesOverlap(array $payload, BarberSchedule $existing): bool
    {
        $fromA = $payload['effective_from'] ?? null;
        $untilA = $payload['effective_until'] ?? null;
        $fromB = $existing->effective_from?->toDateString();
        $untilB = $existing->effective_until?->toDateString();

        if ($untilA !== null && $fromB !== null && $untilA < $fromB) {
            return false;
        }
        if ($untilB !== null && $fromA !== null && $untilB < $fromA) {
            return false;
        }

        return true;
    }

    private function normalizeTime(string $value, string $field): string
    {
        $value = trim($value);
        if (preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
            $value .= ':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value) !== 1) {
            throw ValidationException::withMessages([$field => 'La hora debe tener formato HH:MM.']);
        }
        [$h, $m, $s] = array_map('intval', explode(':', $value));
        if ($h < 0 || $h > 23 || $m < 0 || $m > 59 || $s < 0 || $s > 59) {
            throw ValidationException::withMessages([$field => 'La hora indicada no es válida.']);
        }

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    private function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return $h * 60 + $m;
    }

    private function tenantId(): int
    {
        $tenantId = $this->tenantContext->tenantId();
        if ($tenantId === null) {
            throw ValidationException::withMessages(['tenant' => 'No hay contexto de tenant activo.']);
        }

        return $tenantId;
    }

    private function assertBarber(Barber $barber): void
    {
        if ((int) $barber->tenant_id !== $this->tenantId()) {
            abort(404);
        }
    }
}
