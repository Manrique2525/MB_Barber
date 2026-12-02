<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentIncident;
use App\Models\AppointmentService;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class AppointmentIncidentTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private const DATE = '2026-11-28';

    private const ZONE = 'America/Santo_Domingo';

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-28 15:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow(null);
        parent::tearDown();
    }

    public function test_owner_registra_incidencia_sin_cambiar_el_estado_de_la_cita(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant, 'Luis');
        $customer = $this->customer($tenant, 'Ana');
        $appointment = $this->appointment(
            $tenant,
            $branch,
            $barber,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 10:00',
            $this->service($tenant, 'Corte'),
        );

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'actividad/incidencias'), [
                'appointment' => $appointment->public_id,
                'type' => AppointmentIncident::TYPE_DELAY,
                'description' => '  El cliente espera desde hace diez minutos.  ',
            ])
            ->assertRedirect();

        $incident = AppointmentIncident::query()
            ->withoutGlobalScope('tenant')
            ->where('appointment_id', $appointment->id)
            ->firstOrFail();

        $this->assertSame($tenant->id, $incident->tenant_id);
        $this->assertSame($owner->id, $incident->reported_by_user_id);
        $this->assertSame(AppointmentIncident::TYPE_DELAY, $incident->type);
        $this->assertSame(AppointmentIncident::STATUS_OPEN, $incident->status);
        $this->assertSame('El cliente espera desde hace diez minutos.', $incident->description);
        $this->assertNull($incident->resolved_at_utc);
        $this->assertSame(
            Appointment::STATUS_CONFIRMED,
            Appointment::query()->withoutGlobalScope('tenant')->whereKey($appointment->id)->value('status'),
        );

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'action' => 'appointment_incident.created',
            'module' => 'operations',
            'auditable_type' => $incident->getMorphClass(),
            'auditable_id' => $incident->getKey(),
        ]);

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertTrue($activity['incidents']['can_create']);
        $this->assertSame(1, count($activity['incidents']['open']));
        $this->assertSame([], $activity['incidents']['history']);
        $row = $activity['incidents']['open'][0];
        $this->assertSame($incident->public_id, $row['public_id']);
        $this->assertSame('delay', $row['type']);
        $this->assertSame('Abierta', $row['status_label']);
        $this->assertTrue($row['can_resolve']);
        $this->assertSame($appointment->public_id, $row['appointment']['public_id']);
        $this->assertSame('2026-11-28', $row['appointment']['date']);
        $this->assertSame('10:00', $row['appointment']['time']);
        $this->assertSame('10:30', $row['appointment']['end_time']);
        $this->assertSame('Luis Perez', $row['appointment']['barber']);
        $this->assertSame('Ana Prueba', $row['appointment']['customer']);
        $this->assertSame($owner->name, $row['reported_by']);
        $this->assertSame('2026-11-28', $row['reported_at']['date']);
        $this->assertSame(self::ZONE, $row['reported_at']['timezone']);
        $this->assertStringContainsString('/actividad', $row['appointment']['href']);
        $this->assertStringContainsString($appointment->public_id, $row['appointment']['href']);
    }

    public function test_resuelve_incidencia_con_responsable_fecha_y_nota_sin_doble_cierre(): void
    {
        [$tenant, $owner] = $this->context();
        $appointment = $this->appointment(
            $tenant,
            $this->branch($tenant),
            $this->barber($tenant),
            $this->customer($tenant, 'Beto'),
            Appointment::STATUS_CHECKED_IN,
            '2026-11-28 11:00',
            $this->service($tenant, 'Corte'),
        );
        $incident = AppointmentIncident::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'reported_by_user_id' => $owner->id,
            'type' => AppointmentIncident::TYPE_CUSTOMER_ABSENT,
            'description' => 'El cliente no se presento al inicio.',
        ]);

        $path = $this->tenantPath(
            $tenant,
            'actividad/incidencias/'.$incident->public_id.'/resolver',
        );

        $this->actingAsTenant($owner, $tenant)
            ->patch($path, ['resolution_note' => '  Se contacto al cliente y se acordo esperar.  '])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(AppointmentIncident::STATUS_RESOLVED, $incident->status);
        $this->assertSame($owner->id, $incident->resolved_by_user_id);
        $this->assertSame('Se contacto al cliente y se acordo esperar.', $incident->resolution_note);
        $this->assertNotNull($incident->resolved_at_utc);
        $this->assertSame(
            Appointment::STATUS_CHECKED_IN,
            Appointment::query()->withoutGlobalScope('tenant')->whereKey($appointment->id)->value('status'),
        );

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'action' => 'appointment_incident.resolved',
            'module' => 'operations',
            'auditable_type' => $incident->getMorphClass(),
            'auditable_id' => $incident->getKey(),
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->patch($path, ['resolution_note' => 'Segundo cierre manipulando el estado.'])
            ->assertSessionHasErrors('incident');

        $incident->refresh();
        $this->assertSame('Se contacto al cliente y se acordo esperar.', $incident->resolution_note);

        $activity = $this->activity($this->open($owner, $tenant));
        $this->assertSame([], $activity['incidents']['open']);
        $this->assertSame(1, count($activity['incidents']['history']));
        $this->assertSame($incident->public_id, $activity['incidents']['history'][0]['public_id']);
        $this->assertSame($owner->name, $activity['incidents']['history'][0]['resolved_by']);
        $this->assertFalse($activity['incidents']['history'][0]['can_resolve']);
    }

    public function test_barbero_solo_registra_y_resuelve_incidencias_de_su_agenda(): void
    {
        [$tenant] = $this->context();
        $user = $this->createMember($tenant, 'barber');
        $own = $this->barber($tenant, 'Propio', $user);
        $other = $this->barber($tenant, 'Ajeno');
        $branch = $this->branch($tenant);
        $customer = $this->customer($tenant, 'Carla');
        $service = $this->service($tenant, 'Corte');
        $ownAppointment = $this->appointment(
            $tenant,
            $branch,
            $own,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 12:00',
            $service,
        );
        $otherAppointment = $this->appointment(
            $tenant,
            $branch,
            $other,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 13:00',
            $service,
        );
        $otherIncident = AppointmentIncident::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $otherAppointment->id,
            'description' => 'Incidencia de otro barbero.',
        ]);

        $this->actingAsTenant($user, $tenant)
            ->post($this->tenantPath($tenant, 'actividad/incidencias'), [
                'appointment' => $ownAppointment->public_id,
                'type' => AppointmentIncident::TYPE_SCHEDULE_CONFLICT,
                'description' => 'Se solapa con otro servicio.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('appointment_incidents', [
            'tenant_id' => $tenant->id,
            'appointment_id' => $ownAppointment->id,
            'reported_by_user_id' => $user->id,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->post($this->tenantPath($tenant, 'actividad/incidencias'), [
                'appointment' => $otherAppointment->public_id,
                'type' => AppointmentIncident::TYPE_DELAY,
                'description' => 'Intento de registrar una cita ajena.',
            ])
            ->assertSessionHasErrors('appointment');

        $this->assertDatabaseMissing('appointment_incidents', [
            'tenant_id' => $tenant->id,
            'appointment_id' => $otherAppointment->id,
            'reported_by_user_id' => $user->id,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->patch($this->tenantPath(
                $tenant,
                'actividad/incidencias/'.$otherIncident->public_id.'/resolver',
            ))
            ->assertNotFound();

        $activity = $this->activity($this->open($user, $tenant));
        $this->assertSame('own_barber', $activity['scope']);
        $this->assertSame(1, count($activity['incidents']['open']));
        $this->assertSame(
            $ownAppointment->public_id,
            $activity['incidents']['open'][0]['appointment']['public_id'],
        );
        $this->assertNotContains(
            $otherIncident->public_id,
            array_column($activity['incidents']['open'], 'public_id'),
        );
    }

    public function test_permisos_de_consulta_no_habilitan_registrar_ni_resolver(): void
    {
        [$tenant, $owner] = $this->context();
        $appointment = $this->appointment(
            $tenant,
            $this->branch($tenant),
            $this->barber($tenant),
            $this->customer($tenant, 'Diana'),
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 14:00',
            $this->service($tenant, 'Corte'),
        );
        $incident = AppointmentIncident::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
        ]);

        $role = Role::query()->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'owner')
            ->firstOrFail();
        $permissionIds = Permission::query()->withoutGlobalScope('tenant')
            ->whereIn('slug', ['appointments.update', 'appointments.manage_status'])
            ->pluck('id');
        $role->permissions()->detach($permissionIds);

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'actividad/incidencias'), [
                'appointment' => $appointment->public_id,
                'type' => AppointmentIncident::TYPE_OTHER,
                'description' => 'No deberia registrarse.',
            ])
            ->assertForbidden();

        $this->actingAsTenant($owner, $tenant)
            ->patch($this->tenantPath(
                $tenant,
                'actividad/incidencias/'.$incident->public_id.'/resolver',
            ))
            ->assertForbidden();

        $this->assertSame(
            AppointmentIncident::STATUS_OPEN,
            AppointmentIncident::query()->withoutGlobalScope('tenant')
                ->whereKey($incident->id)
                ->value('status'),
        );

        $activity = $this->activity($this->open($owner, $tenant));
        $this->assertFalse($activity['incidents']['can_create']);
        $this->assertFalse($activity['incidents']['can_resolve']);
        $this->assertFalse($activity['incidents']['open'][0]['can_resolve']);
        $this->assertStringContainsString('no registrar ni resolver', $activity['incidents']['notice']);
    }

    public function test_incidencias_respetan_sucursal_barbero_y_cita_pero_no_la_fecha(): void
    {
        [$tenant, $owner] = $this->context();
        $north = $this->branch($tenant, 'Norte');
        $south = $this->branch($tenant, 'Sur');
        $luis = $this->barber($tenant, 'Luis');
        $ana = $this->barber($tenant, 'Ana');
        $customer = $this->customer($tenant, 'Elena');
        $service = $this->service($tenant, 'Corte');
        $current = $this->appointment(
            $tenant,
            $north,
            $luis,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 16:00',
            $service,
        );
        $previous = $this->appointment(
            $tenant,
            $north,
            $luis,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-27 16:00',
            $service,
        );
        $southAppointment = $this->appointment(
            $tenant,
            $south,
            $ana,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 17:00',
            $service,
        );

        foreach ([$current, $previous, $southAppointment] as $index => $appointment) {
            AppointmentIncident::factory()->create([
                'tenant_id' => $tenant->id,
                'appointment_id' => $appointment->id,
                'type' => $index === 0
                    ? AppointmentIncident::TYPE_DELAY
                    : AppointmentIncident::TYPE_OTHER,
                'description' => 'Incidencia '.$index,
            ]);
        }

        $northActivity = $this->activity($this->open($owner, $tenant, [
            'branch' => $north->public_id,
        ]));
        $publicIds = array_column($northActivity['incidents']['open'], 'public_id');

        $this->assertCount(2, $publicIds);
        $this->assertContains(
            AppointmentIncident::query()->withoutGlobalScope('tenant')
                ->where('appointment_id', $current->id)
                ->value('public_id'),
            $publicIds,
        );
        $this->assertContains(
            AppointmentIncident::query()->withoutGlobalScope('tenant')
                ->where('appointment_id', $previous->id)
                ->value('public_id'),
            $publicIds,
        );
        $this->assertNotContains(
            AppointmentIncident::query()->withoutGlobalScope('tenant')
                ->where('appointment_id', $southAppointment->id)
                ->value('public_id'),
            $publicIds,
        );

        $barberActivity = $this->activity($this->open($owner, $tenant, [
            'barber' => $ana->public_id,
        ]));
        $this->assertCount(1, $barberActivity['incidents']['open']);
        $this->assertSame(
            $southAppointment->public_id,
            $barberActivity['incidents']['open'][0]['appointment']['public_id'],
        );

        $appointmentActivity = $this->activity($this->open($owner, $tenant, [
            'appointment' => $previous->public_id,
        ]));
        $this->assertCount(1, $appointmentActivity['incidents']['open']);
        $this->assertSame(
            $previous->public_id,
            $appointmentActivity['incidents']['open'][0]['appointment']['public_id'],
        );
    }

    public function test_valida_cita_tipo_y_descripcion_contra_ids_manipulados(): void
    {
        [$tenant, $owner] = $this->context();
        $appointment = $this->appointment(
            $tenant,
            $this->branch($tenant),
            $this->barber($tenant),
            $this->customer($tenant, 'Frida'),
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 18:00',
            $this->service($tenant, 'Corte'),
        );
        $path = $this->tenantPath($tenant, 'actividad/incidencias');

        $this->actingAsTenant($owner, $tenant)
            ->post($path, [])
            ->assertSessionHasErrors(['appointment', 'type', 'description']);

        $this->actingAsTenant($owner, $tenant)
            ->post($path, [
                'appointment' => '01JINEXISTENTE0000000000000',
                'type' => 'venta',
                'description' => 'No',
            ])
            ->assertSessionHasErrors(['appointment', 'type', 'description']);

        $this->actingAsTenant($owner, $tenant)
            ->post($path, [
                'appointment' => $appointment->public_id,
                'type' => AppointmentIncident::TYPE_SERVICE_ISSUE,
                'description' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('description');

        $this->assertSame(
            0,
            AppointmentIncident::query()->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->count(),
        );
    }

    /** @return array{0: Tenant, 1: User} */
    private function context(): array
    {
        $tenant = $this->createTenant('Incidencias '.Str()->random(4));
        $tenant->forceFill(['timezone' => self::ZONE])->saveQuietly();

        return [$tenant, $this->createMember($tenant, 'owner')];
    }

    private function branch(Tenant $tenant, string $name = 'Central'): Branch
    {
        return Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'timezone' => self::ZONE,
        ]);
    }

    private function barber(Tenant $tenant, string $name = 'Luis', ?User $user = null): Barber
    {
        return Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $name,
            'last_name' => 'Perez',
            'user_id' => $user?->id,
        ]);
    }

    private function customer(Tenant $tenant, string $name): Customer
    {
        return Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $name,
            'last_name' => 'Prueba',
        ]);
    }

    private function service(Tenant $tenant, string $name): Service
    {
        return Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
        ]);
    }

    private function appointment(
        Tenant $tenant,
        Branch $branch,
        Barber $barber,
        Customer $customer,
        string $status,
        string $localStart,
        Service $service,
    ): Appointment {
        $start = CarbonImmutable::parse($localStart, self::ZONE)->utc();
        $end = $start->addMinutes(30);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'start_at_utc' => $start,
            'end_at_utc' => $end,
            'occupied_start_at_utc' => $start,
            'occupied_end_at_utc' => $end,
            'local_timezone' => self::ZONE,
            'currency_code' => 'DOP',
        ]);

        AppointmentService::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'service_id' => $service->id,
            'sort_order' => 1,
            'service_name_snapshot' => $service->name,
        ]);

        return $appointment;
    }

    /** @param array<string, mixed> $query */
    private function open(User $user, Tenant $tenant, array $query = []): TestResponse
    {
        $url = $this->tenantPath($tenant, 'actividad');

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAsTenant($user, $tenant)->get($url);
    }

    /** @return array<string, mixed> */
    private function activity(TestResponse $response): array
    {
        return $response->inertiaProps('activity');
    }
}
