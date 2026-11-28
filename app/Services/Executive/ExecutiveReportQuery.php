<?php

namespace App\Services\Executive;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class ExecutiveReportQuery
{
    public function __construct(
        private Tenant $tenant,
        private array $filters,
        private ExecutivePeriod $period,
        private TenantContext $context,
    ) {}

    public function context(): array
    {
        $branchPublicId = (string) $this->filters['branch'];
        $barberPublicId = (string) $this->filters['barber'];
        $servicePublicId = (string) $this->filters['service'];

        $branchId = $this->resolveId(Branch::class, $branchPublicId);
        $barberId = $this->resolveId(Barber::class, $barberPublicId);
        $serviceId = $this->resolveId(Service::class, $servicePublicId);

        if ($this->invalidFilter($branchPublicId, $branchId)
            || $this->invalidFilter($barberPublicId, $barberId)
            || $this->invalidFilter($servicePublicId, $serviceId)) {
            return ['empty' => true];
        }

        if ($this->context->mustLimitToOwnBarber()) {
            $ownBarber = $this->context->ownBarber();

            if ($ownBarber === null) {
                return ['empty' => true];
            }

            $barberId = (int) $ownBarber->id;
        }

        return [
            'empty' => false,
            'branch_id' => $branchId,
            'barber_id' => $barberId,
            'service_id' => $serviceId,
            'status' => (string) $this->filters['status'],
            'scope' => $this->context->mustLimitToOwnBarber() ? 'own_barber' : 'tenant',
        ];
    }

    public function timezones(array $context): array
    {
        if ($context['empty'] === true) {
            return [$this->period->tenantTimezone()];
        }

        $query = $this->baseAppointmentsQuery($context);
        $timezones = $query->distinct()->pluck('appointments.local_timezone')->all();

        return $timezones === [] ? [$this->period->tenantTimezone()] : $timezones;
    }

    public function appointments(array $context, array $bounds, array $overrides = []): Builder
    {
        if ($context['empty'] === true) {
            $query = $this->baseAppointmentsQuery($context);

            return $query->whereRaw('1 = 0');
        }

        $query = $this->baseAppointmentsQuery($context, $overrides);

        return $this->applyBounds($query, $bounds);
    }

    public function previousAppointments(array $context, array $bounds): Builder
    {
        return $this->appointments($context, $bounds);
    }

    public function baseAppointmentsQuery(array $context, array $overrides = []): Builder
    {
        $query = DB::table('appointments')
            ->where('appointments.tenant_id', $this->tenant->id);

        $branchId = array_key_exists('branch_id', $overrides)
            ? $overrides['branch_id']
            : ($context['branch_id'] ?? null);
        $barberId = array_key_exists('barber_id', $overrides)
            ? $overrides['barber_id']
            : ($context['barber_id'] ?? null);
        $serviceId = array_key_exists('service_id', $overrides)
            ? $overrides['service_id']
            : ($context['service_id'] ?? null);
        $status = array_key_exists('status', $overrides)
            ? $overrides['status']
            : ($context['status'] ?? 'all');

        if ($branchId !== null) {
            $query->where('appointments.branch_id', $branchId);
        }

        if ($barberId !== null) {
            $query->where('appointments.barber_id', $barberId);
        }

        if ($serviceId !== null) {
            $query->whereExists(function (Builder $subquery) use ($serviceId): void {
                $subquery->select(DB::raw(1))
                    ->from('appointment_services')
                    ->whereColumn('appointment_services.appointment_id', 'appointments.id')
                    ->where('appointment_services.tenant_id', $this->tenant->id)
                    ->where('appointment_services.service_id', $serviceId);
            });
        }

        if ($status !== 'all') {
            $query->where('appointments.status', $status);
        }

        return $query;
    }

    private function applyBounds(Builder $query, array $bounds): Builder
    {
        return $query->where(function (Builder $outer) use ($bounds): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where('appointments.start_at_utc', '>=', $range['start'])
                        ->where('appointments.start_at_utc', '<', $range['end_exclusive']);
                });
            }
        });
    }

    private function resolveId(string $modelClass, string $publicId): ?int
    {
        if ($publicId === '' || $publicId === 'all') {
            return null;
        }

        $id = $modelClass::query()->where('public_id', $publicId)->value('id');

        return $id === null ? null : (int) $id;
    }

    private function invalidFilter(string $publicId, ?int $resolvedId): bool
    {
        return $publicId !== '' && $publicId !== 'all' && $resolvedId === null;
    }
}
