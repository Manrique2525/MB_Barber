<?php

namespace App\Services\Agenda;

use App\Models\Barber;
use App\Models\BarberTimeOff;
use App\Models\Branch;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BarberTimeOffService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TenantTimezoneResolver $timezoneResolver,
    ) {}

    /** @return Collection<int, BarberTimeOff> */
    public function forBarber(Barber $barber): Collection
    {
        $this->assertBarber($barber);

        return BarberTimeOff::query()->where('barber_id', $barber->id)->orderByDesc('start_at_utc')->get();
    }

    /** @param array<string, mixed> $data */
    public function create(Barber $barber, array $data): BarberTimeOff
    {
        $this->assertBarber($barber);
        $payload = $this->normalize($barber, $data);

        $timeOff = BarberTimeOff::query()->create($payload);
        AuditLogger::log('barber_time_off.created', 'barber_time_offs', 'success', auditable: $timeOff, context: [
            'barber_public_id' => $barber->public_id,
            'type' => $timeOff->type,
            'start_at_utc' => $timeOff->start_at_utc?->toIso8601String(),
            'end_at_utc' => $timeOff->end_at_utc?->toIso8601String(),
        ]);

        return $timeOff;
    }

    /** @param array<string, mixed> $data */
    public function update(BarberTimeOff $timeOff, array $data): BarberTimeOff
    {
        $barber = $timeOff->barber()->withoutGlobalScope('tenant')->firstOrFail();
        $this->assertBarber($barber);
        $payload = $this->normalize($barber, array_merge($timeOff->only([
            'branch_id', 'type', 'start_at_utc', 'end_at_utc', 'local_timezone', 'reason',
        ]), $data), $timeOff);

        $timeOff->fill($payload);
        $timeOff->save();

        AuditLogger::log('barber_time_off.updated', 'barber_time_offs', 'success', auditable: $timeOff, context: [
            'barber_public_id' => $barber->public_id,
            'type' => $timeOff->type,
        ]);

        return $timeOff;
    }

    public function delete(BarberTimeOff $timeOff): void
    {
        $barber = $timeOff->barber()->withoutGlobalScope('tenant')->firstOrFail();
        $this->assertBarber($barber);
        AuditLogger::log('barber_time_off.deleted', 'barber_time_offs', 'success', auditable: $timeOff, context: [
            'barber_public_id' => $barber->public_id,
            'type' => $timeOff->type,
        ]);
        $timeOff->delete();
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalize(Barber $barber, array $data, ?BarberTimeOff $existing = null): array
    {
        $tenantId = $this->tenantId();
        $branch = null;
        if (! empty($data['branch_public_id'])) {
            $branch = Branch::query()->where('tenant_id', $tenantId)->where('public_id', (string) $data['branch_public_id'])->first();
            if ($branch === null) {
                throw ValidationException::withMessages(['branch_public_id' => 'La sucursal seleccionada no es válida.']);
            }
        } elseif (array_key_exists('branch_id', $data) && $data['branch_id'] !== null && $data['branch_id'] !== '') {
            $branch = Branch::query()->where('tenant_id', $tenantId)->find((int) $data['branch_id']);
            if ($branch === null) {
                throw ValidationException::withMessages(['branch_id' => 'La sucursal seleccionada no es válida.']);
            }
        } elseif ($existing?->branch_id) {
            $branch = Branch::query()->where('tenant_id', $tenantId)->find($existing->branch_id);
        }

        $type = (string) ($data['type'] ?? $existing?->type ?? '');
        if (! in_array($type, ['day_off', 'vacation', 'sick_leave', 'personal', 'block', 'exception'], true)) {
            throw ValidationException::withMessages(['type' => 'El tipo de ausencia no es válido.']);
        }

        $timezone = (string) ($data['local_timezone'] ?? $existing?->local_timezone ?? $this->timezoneResolver->resolve(app(TenantContext::class)->tenant(), $branch));
        try {
            $timezone = $this->timezoneResolver->assertValidTimezone($timezone);
            $startDt = $this->parseDateTime($data['start_at_utc'] ?? $existing?->start_at_utc, $timezone, 'start_at_utc', $data['start_at_local'] ?? null);
            $endDt = $this->parseDateTime($data['end_at_utc'] ?? $existing?->end_at_utc, $timezone, 'end_at_utc', $data['end_at_local'] ?? null);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['start_at_local' => $e->getMessage()]);
        }

        if ($endDt->lessThanOrEqualTo($startDt)) {
            throw ValidationException::withMessages(['end_at_utc' => 'La fecha/hora de fin debe ser posterior al inicio.']);
        }

        return [
            'tenant_id' => $tenantId,
            'branch_id' => $branch?->id,
            'barber_id' => $barber->id,
            'type' => $type,
            'start_at_utc' => $startDt,
            'end_at_utc' => $endDt,
            'local_timezone' => $timezone,
            'reason' => array_key_exists('reason', $data) ? (trim((string) $data['reason']) ?: null) : $existing?->reason,
            'created_by_user_id' => $existing?->created_by_user_id ?? auth()->id(),
        ];
    }

    private function parseDateTime(mixed $utcValue, string $timezone, string $field, mixed $localValue): CarbonImmutable
    {
        if (is_string($localValue) && trim($localValue) !== '') {
            return $this->timezoneResolver->toUtc($localValue, $timezone);
        }
        if ($utcValue instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($utcValue)->utc();
        }
        if (is_string($utcValue) && trim($utcValue) !== '') {
            $value = trim($utcValue);
            if (preg_match('/^\d{4}-\d{2}-\d{2}T?\d{2}:\d{2}/', $value)) {
                return CarbonImmutable::parse($value, 'UTC')->utc();
            }
        }
        throw ValidationException::withMessages([$field => 'La fecha y hora indicada no es válida.']);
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
