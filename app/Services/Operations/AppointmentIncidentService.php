<?php

namespace App\Services\Operations;

use App\Models\Appointment;
use App\Models\AppointmentIncident;
use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AppointmentIncidentService
{
    public const ACTIVITY_LIMIT = 80;

    public const HISTORY_LIMIT = 20;

    public const MANAGE_PERMISSIONS = [
        'appointments.update',
        'appointments.manage_status',
    ];

    public function __construct(
        private readonly AppointmentDayScope $scope,
        private readonly TenantTimezoneResolver $timezoneResolver,
    ) {}

    public static function canManage(TenantContext $context): bool
    {
        return $context->hasAnyPermission(self::MANAGE_PERMISSIONS);
    }

    /**
     * @param  array{type: string, description: string}  $data
     */
    public function create(TenantContext $context, Appointment $appointment, array $data): AppointmentIncident
    {
        $this->assertAppointmentVisible($context, $appointment);

        $incident = AppointmentIncident::query()->create([
            'tenant_id' => $appointment->tenant_id,
            'appointment_id' => $appointment->id,
            'reported_by_user_id' => $this->actorId($context),
            'type' => (string) $data['type'],
            'status' => AppointmentIncident::STATUS_OPEN,
            'description' => trim((string) $data['description']),
        ]);

        AuditLogger::log(
            'appointment_incident.created',
            'operations',
            'success',
            (int) $appointment->tenant_id,
            $incident,
            [
                'appointment_public_id' => $appointment->public_id,
                'type' => $incident->type,
                'status' => $incident->status,
            ],
        );

        return $incident;
    }

    public function resolve(TenantContext $context, string $publicId, ?string $resolutionNote): AppointmentIncident
    {
        return DB::transaction(function () use ($context, $publicId, $resolutionNote): AppointmentIncident {
            $incident = AppointmentIncident::query()
                ->where('public_id', $publicId)
                ->with(['appointment:id,tenant_id,public_id,barber_id'])
                ->lockForUpdate()
                ->first();

            $appointment = $incident?->appointment;

            if (! $incident instanceof AppointmentIncident || ! $appointment instanceof Appointment) {
                abort(404);
            }

            $this->assertAppointmentVisible($context, $appointment);

            if (! $incident->isOpen()) {
                throw ValidationException::withMessages([
                    'incident' => 'La incidencia ya está resuelta.',
                ]);
            }

            $incident->forceFill([
                'status' => AppointmentIncident::STATUS_RESOLVED,
                'resolution_note' => $resolutionNote === null || trim($resolutionNote) === ''
                    ? null
                    : trim($resolutionNote),
                'resolved_by_user_id' => $this->actorId($context),
                'resolved_at_utc' => CarbonImmutable::now('UTC'),
            ])->save();

            AuditLogger::log(
                'appointment_incident.resolved',
                'operations',
                'success',
                (int) $incident->tenant_id,
                $incident,
                [
                    'appointment_public_id' => $appointment->public_id,
                    'type' => $incident->type,
                    'status' => $incident->status,
                ],
            );

            return $incident;
        });
    }

    /** @return array<string, mixed> */
    public function forActivity(
        Builder $appointmentsBase,
        Tenant $tenant,
        TenantContext $context,
        string $tenantTimezone,
    ): array {
        $canManage = self::canManage($context);
        $visibleAppointments = (clone $appointmentsBase)->select('appointments.id');

        $rows = AppointmentIncident::query()
            ->join('appointments as incident_appointments', function ($join): void {
                $join->on('incident_appointments.id', '=', 'appointment_incidents.appointment_id')
                    ->on('incident_appointments.tenant_id', '=', 'appointment_incidents.tenant_id');
            })
            ->leftJoin('branches as incident_branches', 'incident_branches.id', '=', 'incident_appointments.branch_id')
            ->leftJoin('barbers as incident_barbers', 'incident_barbers.id', '=', 'incident_appointments.barber_id')
            ->leftJoin('customers as incident_customers', 'incident_customers.id', '=', 'incident_appointments.customer_id')
            ->leftJoin('users as incident_reporters', 'incident_reporters.id', '=', 'appointment_incidents.reported_by_user_id')
            ->leftJoin('users as incident_resolvers', 'incident_resolvers.id', '=', 'appointment_incidents.resolved_by_user_id')
            ->whereIn('appointment_incidents.appointment_id', $visibleAppointments)
            ->orderByRaw("case when appointment_incidents.status = 'open' then 0 else 1 end")
            ->orderByRaw('case when appointment_incidents.status = \'open\' then appointment_incidents.created_at else appointment_incidents.resolved_at_utc end desc')
            ->orderByDesc('appointment_incidents.id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get([
                'appointment_incidents.id as incident_id',
                'appointment_incidents.public_id',
                'appointment_incidents.type',
                'appointment_incidents.status',
                'appointment_incidents.description',
                'appointment_incidents.resolution_note',
                'appointment_incidents.created_at',
                'appointment_incidents.resolved_at_utc',
                'incident_appointments.public_id as appointment_public_id',
                'incident_appointments.start_at_utc as appointment_start_at_utc',
                'incident_appointments.end_at_utc as appointment_end_at_utc',
                'incident_appointments.local_timezone',
                'incident_branches.public_id as branch_public_id',
                'incident_branches.name as branch_name',
                'incident_barbers.first_name as barber_first_name',
                'incident_barbers.last_name as barber_last_name',
                'incident_customers.first_name as customer_first_name',
                'incident_customers.last_name as customer_last_name',
                'incident_reporters.name as reported_by_name',
                'incident_resolvers.name as resolved_by_name',
            ]);

        $open = [];
        $history = [];

        foreach ($rows as $row) {
            $incident = $this->activityRow($row, $tenant, $tenantTimezone, $canManage);

            if ($row->status === AppointmentIncident::STATUS_OPEN) {
                $open[] = $incident;
            } else {
                $history[] = $incident;
            }
        }

        $limited = $rows->count() >= self::ACTIVITY_LIMIT;
        $history = array_slice($history, 0, self::HISTORY_LIMIT);

        return [
            'can_create' => $canManage,
            'can_resolve' => $canManage,
            'types' => AppointmentIncident::typeOptions(),
            'open' => $open,
            'history' => $history,
            'history_limit' => self::HISTORY_LIMIT,
            'limited' => $limited,
            'notice' => $this->notice($canManage, $limited),
        ];
    }

    /** @return array<string, mixed> */
    private function activityRow(
        AppointmentIncident $row,
        Tenant $tenant,
        string $tenantTimezone,
        bool $canManage,
    ): array {
        $timezone = $this->scope->safeTimezone((string) $row->local_timezone, $tenantTimezone);
        $startAt = CarbonImmutable::parse((string) $row->appointment_start_at_utc, 'UTC');
        $endAt = CarbonImmutable::parse((string) $row->appointment_end_at_utc, 'UTC');
        $createdAt = $row->created_at instanceof \DateTimeInterface
            ? CarbonImmutable::instance($row->created_at)
            : CarbonImmutable::parse((string) $row->created_at, 'UTC');
        $resolvedAt = $row->resolved_at_utc instanceof \DateTimeInterface
            ? CarbonImmutable::instance($row->resolved_at_utc)
            : ($row->resolved_at_utc === null ? null : CarbonImmutable::parse((string) $row->resolved_at_utc, 'UTC'));
        $customerName = trim((string) $row->customer_first_name.' '.(string) $row->customer_last_name);
        $barberName = trim((string) $row->barber_first_name.' '.(string) $row->barber_last_name);
        $statusLabel = $row->status === AppointmentIncident::STATUS_OPEN ? 'Abierta' : 'Resuelta';

        return [
            'public_id' => $row->public_id,
            'type' => $row->type,
            'type_label' => AppointmentIncident::TYPE_LABELS[$row->type] ?? $row->type,
            'status' => $row->status,
            'status_label' => $statusLabel,
            'description' => $row->description,
            'resolution_note' => $row->resolution_note,
            'reported_by' => $row->reported_by_name,
            'reported_at' => [
                'date' => $this->timezoneResolverDate($createdAt, $timezone),
                'time' => $this->timezoneResolverTime($createdAt, $timezone),
                'timezone' => $timezone,
            ],
            'resolved_by' => $row->resolved_by_name,
            'resolved_at' => $resolvedAt === null ? null : [
                'date' => $this->timezoneResolverDate($resolvedAt, $timezone),
                'time' => $this->timezoneResolverTime($resolvedAt, $timezone),
                'timezone' => $timezone,
            ],
            'can_resolve' => $canManage && $row->status === AppointmentIncident::STATUS_OPEN,
            'appointment' => [
                'public_id' => $row->appointment_public_id,
                'date' => $this->timezoneResolverDate($startAt, $timezone),
                'time' => $this->timezoneResolverTime($startAt, $timezone),
                'end_time' => $this->timezoneResolverTime($endAt, $timezone),
                'href' => route('app.activity.index', [
                    'tenantSlug' => $tenant->slug,
                    'date' => $this->timezoneResolverDate($startAt, $timezone),
                    'appointment' => $row->appointment_public_id,
                ], false),
                'branch' => $row->branch_public_id === null ? null : [
                    'public_id' => $row->branch_public_id,
                    'name' => $row->branch_name,
                ],
                'barber' => $barberName === '' ? null : $barberName,
                'customer' => $customerName === '' ? null : $customerName,
            ],
        ];
    }

    private function assertAppointmentVisible(TenantContext $context, Appointment $appointment): void
    {
        if (! $context->mustLimitToOwnBarber()) {
            return;
        }

        $ownBarber = $context->ownBarber();

        if ($ownBarber === null || (int) $appointment->barber_id !== (int) $ownBarber->id) {
            abort(404);
        }
    }

    private function actorId(TenantContext $context): ?int
    {
        $userId = $context->user()?->id ?? Auth::id();

        return $userId === null ? null : (int) $userId;
    }

    private function timezoneResolverDate(CarbonImmutable $moment, string $timezone): string
    {
        return $this->timezoneResolver->toLocal($moment, $timezone)->toDateString();
    }

    private function timezoneResolverTime(CarbonImmutable $moment, string $timezone): string
    {
        return $this->timezoneResolver->toLocal($moment, $timezone)->format('H:i');
    }

    private function notice(bool $canManage, bool $limited): string
    {
        $notice = 'Las incidencias respetan la sucursal, el barbero y la cita seleccionados, pero no el filtro de fecha de la jornada.';

        if (! $canManage) {
            $notice .= ' Puedes consultarlas, pero no registrar ni resolver incidencias.';
        }

        if ($limited) {
            $notice .= ' Se muestran las '.self::ACTIVITY_LIMIT.' más recientes; acota con los filtros disponibles.';
        }

        return $notice;
    }
}
