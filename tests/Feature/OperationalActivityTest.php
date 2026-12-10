<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentStatusHistory;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyLedgerEntry;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class OperationalActivityTest extends TestCase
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

    public function test_actividades_reales_del_dia_se_clasifican_por_estado_y_tiempo(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Ana');
        $service = $this->service($tenant, 'Corte');

        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 16:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 09:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CHECKED_IN, '2026-11-28 10:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CANCELLED, '2026-11-28 17:00', $service, '2026-11-28 11:30');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_COMPLETED, '2026-11-28 09:30', $service, '2026-11-28 10:00');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_NO_SHOW, '2026-11-28 10:00', $service, '2026-11-28 10:20');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_COMPLETED, '2026-11-27 09:30', $service, '2026-11-27 10:00');

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertTrue($activity['available']);
        $this->assertSame([
            'all' => 6,
            'attention' => 2,
            'upcoming' => 1,
            'cancelled' => 1,
            'completed' => 1,
            'no_show' => 1,
        ], $this->summaryCounts($activity['summary']));
        $this->assertSame(6, $activity['items']['total']);
        $this->assertSame(6, count($activity['items']['data']));
        $this->assertSame(
            ['attention' => 2, 'cancelled' => 1, 'completed' => 1, 'no_show' => 1, 'upcoming' => 1],
            $this->sectionCounts($activity['items']['data']),
        );
        $this->assertCount(3, array_filter(
            $activity['items']['data'],
            fn (array $item): bool => $item['pending_services'] === ['Corte'],
        ));
        $this->assertContains(
            'La cita tiene check-in registrado.',
            array_column($activity['items']['data'], 'reason'),
        );
        $this->assertContains(
            'La hora de inicio ya pasó y la cita no tiene estado terminal.',
            array_column($activity['items']['data'], 'reason'),
        );
    }

    public function test_excluye_registros_irrelevantes_y_sin_marca_temporal_confiable(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Beto');
        $service = $this->service($tenant, 'Afeitado');

        $included = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_COMPLETED, '2026-11-27 18:00', $service, '2026-11-27 18:30');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CANCELLED, '2026-11-28 18:00', $service, null);

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertSame(1, $activity['items']['total']);
        $this->assertSame($included->public_id, $activity['items']['data'][0]['public_id']);
    }

    public function test_pulso_en_vivo_y_linea_de_tiempo_de_estados_reales(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Nora');
        $service = $this->service($tenant, 'Corte');

        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_IN_SERVICE, '2026-11-28 10:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CHECKED_IN, '2026-11-28 10:30', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 11:20', $service);
        $late = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 09:00', $service);

        AppointmentStatusHistory::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $late->id,
            'from_status' => Appointment::STATUS_PENDING,
            'to_status' => Appointment::STATUS_CONFIRMED,
            'changed_by_type' => 'user',
            'created_at' => CarbonImmutable::parse('2026-11-28 10:15', self::ZONE)->utc(),
        ]);

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertSame(1, $activity['live']['in_service']);
        $this->assertSame(1, $activity['live']['checked_in']);
        $this->assertSame(1, $activity['live']['starting_soon']);
        $this->assertSame(1, $activity['live']['overdue']);
        $this->assertSame(30, $activity['live']['refresh_interval_seconds']);
        $this->assertSame(
            ['overdue', 'in_service', 'checked_in', 'starting_soon'],
            array_column($activity['live']['alerts'], 'key'),
        );

        $this->assertCount(1, $activity['timeline']);
        $entry = $activity['timeline'][0];
        $this->assertSame('Cambió de Pendiente a Confirmada', $entry['label']);
        $this->assertSame('2026-11-28', $entry['date']);
        $this->assertSame('10:15', $entry['time']);
        $this->assertSame($late->public_id, $entry['appointment']['public_id']);
        $this->assertSame('Nora Prueba', $entry['customer']);
        $this->assertStringContainsString('/actividad', $entry['appointment']['href']);
        $this->assertStringContainsString($late->public_id, $entry['appointment']['href']);
    }

    public function test_separacion_correcta_de_actividades_por_seccion(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Carla');
        $service = $this->service($tenant, 'Corte');

        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_IN_SERVICE, '2026-11-28 10:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CANCELLED, '2026-11-28 18:00', $service, '2026-11-28 11:00');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_COMPLETED, '2026-11-28 09:00', $service, '2026-11-28 09:30');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_NO_SHOW, '2026-11-28 10:00', $service, '2026-11-28 10:20');

        foreach (['attention', 'upcoming', 'cancelled', 'completed', 'no_show'] as $section) {
            $activity = $this->activity($this->open($owner, $tenant, ['section' => $section]));

            $this->assertSame(1, $activity['items']['total']);
            $this->assertSame($section, $activity['items']['data'][0]['section']);
            $this->assertSame($section, $activity['filters']['section']);
        }
    }

    public function test_respeta_zona_horaria_de_sucursal_y_tenant_segun_f03(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant, 'Tokio', 'Asia/Tokyo');
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Diana');
        $service = $this->service($tenant, 'Corte');

        $appointment = $this->appointment(
            $tenant,
            $branch,
            $barber,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 01:00',
            $service,
            null,
            'Asia/Tokyo',
        );

        $activity = $this->activity($this->open($owner, $tenant, ['date' => self::DATE]));
        $item = $activity['items']['data'][0];

        $this->assertSame($appointment->public_id, $item['public_id']);
        $this->assertSame('2026-11-28', $item['date']);
        $this->assertSame('01:00', $item['time']);
        $this->assertSame('Asia/Tokyo', $item['timezone']);
        $this->assertSame('branch', $item['timezone_origin']);
        $this->assertSame(self::ZONE, $activity['timezone']);
        $this->assertContains('Asia/Tokyo', array_column($activity['options']['branches'], 'timezone'));

        $tenantActivity = $this->activity($this->open($owner, $tenant, ['date' => '2026-11-27']));
        $this->assertSame(0, $tenantActivity['items']['total']);
    }

    public function test_aislamiento_entre_tenants(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        [$otherTenant] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Elena');
        $service = $this->service($tenant, 'Corte');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $foreign = $this->appointment(
            $otherTenant,
            $this->branch($otherTenant),
            $this->barber($otherTenant),
            $this->customer($otherTenant, 'Ajena'),
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 18:00',
            $this->service($otherTenant, 'Corte'),
        );

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertSame(1, $activity['items']['total']);
        $this->assertNotContains($foreign->public_id, array_column($activity['items']['data'], 'public_id'));

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($otherTenant, 'actividad'))
            ->assertForbidden();
    }

    public function test_restricciones_por_sucursal(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $north = $this->branch($tenant, 'Norte');
        $south = $this->branch($tenant, 'Sur');
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Frida');
        $service = $this->service($tenant, 'Corte');
        $northAppointment = $this->appointment($tenant, $north, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $south, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 19:00', $service);

        $activity = $this->activity($this->open($owner, $tenant, ['branch' => $north->public_id]));

        $this->assertSame(1, $activity['items']['total']);
        $this->assertSame($northAppointment->public_id, $activity['items']['data'][0]['public_id']);
        $this->assertSame($north->public_id, $activity['filters']['branch']);
    }

    public function test_permisos_actuales_solo_permiten_consultar_agenda_autorizada(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Gabriela');
        $service = $this->service($tenant, 'Corte');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $this->open($owner, $tenant)->assertOk();

        $role = Role::query()->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'owner')
            ->firstOrFail();
        $permissionIds = Permission::query()->withoutGlobalScope('tenant')
            ->whereIn('slug', ['appointments.view', 'appointments.view_own', 'appointments.view_all_barbers'])
            ->pluck('id');
        $role->permissions()->detach($permissionIds);

        $this->open($owner, $tenant)->assertForbidden();
    }

    public function test_barbero_solo_ve_su_agenda_y_no_puede_filtrar_otro_barbero(): void
    {
        [$tenant] = $this->context(self::ZONE);
        $user = $this->createMember($tenant, 'barber');
        $own = $this->barber($tenant, 'Propio', $user);
        $other = $this->barber($tenant, 'Ajeno');
        $branch = $this->branch($tenant);
        $customer = $this->customer($tenant, 'Hilda');
        $service = $this->service($tenant, 'Corte');
        $ownAppointment = $this->appointment($tenant, $branch, $own, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $other, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 19:00', $service);

        $activity = $this->activity($this->open($user, $tenant));

        $this->assertSame('own_barber', $activity['scope']);
        $this->assertSame(1, $activity['items']['total']);
        $this->assertSame($ownAppointment->public_id, $activity['items']['data'][0]['public_id']);
        $this->assertSame([], $activity['options']['branches']);
        $this->assertSame([], $activity['options']['barbers']);
        $this->assertSame('all', $activity['filters']['barber']);

        $this->open($user, $tenant, ['barber' => $other->public_id])->assertSessionHasErrors('barber');
    }

    public function test_identificadores_manipulados_no_alteran_la_consulta(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        [$otherTenant] = $this->context(self::ZONE);
        $foreignBranch = $this->branch($otherTenant, 'Ajena');
        $foreignAppointment = $this->appointment(
            $otherTenant,
            $foreignBranch,
            $this->barber($otherTenant),
            $this->customer($otherTenant, 'Ajena'),
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 18:00',
            $this->service($otherTenant, 'Corte'),
        );

        $this->open($owner, $tenant, ['branch' => $foreignBranch->public_id])->assertSessionHasErrors('branch');
        $this->open($owner, $tenant, ['barber' => '1'])->assertSessionHasErrors('barber');
        $this->open($owner, $tenant, ['appointment' => $foreignAppointment->public_id])->assertSessionHasErrors('appointment');
        $this->open($owner, $tenant, ['page' => '999'])->assertSessionHasErrors('page');
    }

    public function test_enlaces_de_actividad_apuntan_a_recursos_existentes_del_tenant(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Irene');
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $item = $this->activity($this->open($owner, $tenant))['items']['data'][0];
        $actions = collect($item['actions'])->keyBy('key');

        $this->assertStringContainsString('/actividad', $actions->get('view_activity')['href']);
        $this->assertStringContainsString($appointment->public_id, $actions->get('view_activity')['href']);
        $this->assertStringEndsWith('/customers/'.$customer->public_id, $actions->get('view_customer')['href']);
        $this->assertStringEndsWith('/barbers/'.$barber->public_id, $actions->get('view_barber')['href']);
        $this->assertStringEndsWith('/branches/'.$branch->public_id.'/edit', $actions->get('view_branch')['href']);

        foreach (['view_activity', 'view_customer', 'view_barber', 'view_branch'] as $key) {
            $this->get($actions->get($key)['href'])->assertOk();
        }
    }

    public function test_no_expone_acciones_no_implementadas_ni_mutaciones(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Jaime');
        $service = $this->service($tenant, 'Corte');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $actions = $this->activity($this->open($owner, $tenant))['items']['data'][0]['actions'];

        foreach ($actions as $action) {
            $this->assertContains($action['method'], ['GET', null]);

            if (! $action['enabled']) {
                $this->assertNull($action['href']);
                $this->assertNotEmpty($action['reason']);
            }
        }

        $disabled = collect($actions)->keyBy('key');
        $this->assertFalse($disabled->get('manage_appointment')['enabled']);
        $this->assertFalse($disabled->get('create_appointment')['enabled']);
        $this->assertSame('commercial_follow_up', $this->activity($this->open($owner, $tenant))['unavailable'][0]['key']);
    }

    public function test_estados_vacios_y_filtros_invalidos_son_explicitos(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertSame(0, $activity['items']['total']);
        $this->assertSame([], $activity['items']['data']);
        $this->assertSame(0, $this->summaryCounts($activity['summary'])['all']);
        $this->assertNotEmpty($activity['notice']);

        $this->open($owner, $tenant, ['section' => 'ventas'])->assertSessionHasErrors('section');
        $this->open($owner, $tenant, ['date' => '28-11-2026'])->assertSessionHasErrors('date');
    }

    public function test_paginacion_es_correcta(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Karla');
        $service = $this->service($tenant, 'Corte');

        for ($index = 0; $index < 17; $index++) {
            $hour = 12 + intdiv($index, 2);
            $minute = $index % 2 === 0 ? '00' : '30';
            $this->appointment(
                $tenant,
                $branch,
                $barber,
                $customer,
                Appointment::STATUS_CONFIRMED,
                sprintf('2026-11-28 %02d:%s', $hour, $minute),
                $service,
            );
        }

        $first = $this->activity($this->open($owner, $tenant, ['per_page' => 15]))['items'];
        $second = $this->activity($this->open($owner, $tenant, ['per_page' => 15, 'page' => 2]))['items'];

        $this->assertSame(17, $first['total']);
        $this->assertSame(15, count($first['data']));
        $this->assertSame(2, $first['last_page']);
        $this->assertSame(1, $first['current_page']);
        $this->assertSame(2, count($second['data']));
        $this->assertSame(2, $second['current_page']);
    }

    public function test_no_genera_n_plus_one_en_relaciones(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Luisa');
        $service = $this->service($tenant, 'Corte');

        for ($index = 0; $index < 6; $index++) {
            $this->appointment(
                $tenant,
                $branch,
                $barber,
                $customer,
                Appointment::STATUS_CONFIRMED,
                sprintf('2026-11-28 %02d:00', 12 + $index),
                $service,
            );
        }

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        $activity = $this->activity($this->open($owner, $tenant));

        $this->assertSame(6, $activity['items']['total']);
        $this->assertSame(1, count(array_filter($queries, fn (string $sql): bool => str_contains($sql, 'from `appointment_services`'))));
        $this->assertSame(1, count(array_filter($queries, fn (string $sql): bool => str_contains($sql, 'from `customers`') && ! str_contains($sql, 'customer_'))));
        $this->assertLessThanOrEqual(
            12,
            count(array_filter($queries, fn (string $sql): bool => str_contains($sql, 'appointments'))),
        );
    }

    public function test_consultar_no_modifica_citas_ventas_ni_lealtad(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Marta');
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $before = [
            'appointments' => Appointment::query()->withoutGlobalScope('tenant')->count(),
            'services' => AppointmentService::query()->withoutGlobalScope('tenant')->count(),
            'loyalty' => LoyaltyLedgerEntry::query()->withoutGlobalScope('tenant')->count(),
            'status' => (string) Appointment::query()->withoutGlobalScope('tenant')->where('id', $appointment->id)->value('status'),
        ];

        $this->open($owner, $tenant)->assertOk();

        $after = [
            'appointments' => Appointment::query()->withoutGlobalScope('tenant')->count(),
            'services' => AppointmentService::query()->withoutGlobalScope('tenant')->count(),
            'loyalty' => LoyaltyLedgerEntry::query()->withoutGlobalScope('tenant')->count(),
            'status' => (string) Appointment::query()->withoutGlobalScope('tenant')->where('id', $appointment->id)->value('status'),
        ];

        $this->assertSame($before, $after);
    }

    public function test_carga_operativa_por_barbero_y_sucursal_refleja_metricas_reales(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $north = $this->branch($tenant, 'Norte');
        $south = $this->branch($tenant, 'Sur');
        $luis = $this->barber($tenant, 'Luis');
        $ana = $this->barber($tenant, 'Ana');
        $customer = $this->customer($tenant, 'Olga');
        $service = $this->service($tenant, 'Corte');

        $this->appointment($tenant, $north, $luis, $customer, Appointment::STATUS_IN_SERVICE, '2026-11-28 10:00', $service);
        $this->appointment($tenant, $north, $luis, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 09:00', $service);
        $this->appointment($tenant, $north, $luis, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $north, $luis, $customer, Appointment::STATUS_CANCELLED, '2026-11-28 17:00', $service, '2026-11-28 11:30');
        $this->appointment($tenant, $south, $ana, $customer, Appointment::STATUS_COMPLETED, '2026-11-28 09:30', $service, '2026-11-28 10:00');
        $this->appointment($tenant, $south, $ana, $customer, Appointment::STATUS_NO_SHOW, '2026-11-28 10:00', $service, '2026-11-28 10:20');
        $this->appointment($tenant, $south, $ana, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 19:00', $service);
        $this->appointment($tenant, $north, $luis, $customer, Appointment::STATUS_CONFIRMED, '2026-11-27 18:00', $service);

        $activity = $this->activity($this->open($owner, $tenant));
        $barbers = $this->workloadByName($activity['workload']['by_barber']);
        $branches = $this->workloadByName($activity['workload']['by_branch']);

        $this->assertSame(['Luis Pérez', 'Ana Pérez'], array_keys($barbers));
        $this->assertSame(4, $barbers['Luis Pérez']['appointment_count']);
        $this->assertSame(3, $barbers['Luis Pérez']['active_count']);
        $this->assertSame(2, $barbers['Luis Pérez']['attention_count']);
        $this->assertSame(90, $barbers['Luis Pérez']['booked_minutes']);
        $this->assertSame(3, $barbers['Ana Pérez']['appointment_count']);
        $this->assertSame(1, $barbers['Ana Pérez']['active_count']);
        $this->assertSame(0, $barbers['Ana Pérez']['attention_count']);
        $this->assertSame(60, $barbers['Ana Pérez']['booked_minutes']);

        $this->assertSame(['Norte', 'Sur'], array_keys($branches));
        $this->assertSame(4, $branches['Norte']['appointment_count']);
        $this->assertSame(3, $branches['Norte']['active_count']);
        $this->assertSame(2, $branches['Norte']['attention_count']);
        $this->assertSame(90, $branches['Norte']['booked_minutes']);
        $this->assertSame(3, $branches['Sur']['appointment_count']);
        $this->assertSame(1, $branches['Sur']['active_count']);
        $this->assertSame(0, $branches['Sur']['attention_count']);
        $this->assertSame(60, $branches['Sur']['booked_minutes']);

        $this->assertStringContainsString('barber='.$luis->public_id, $barbers['Luis Pérez']['href']);
        $this->assertStringContainsString('branch='.$north->public_id, $branches['Norte']['href']);
        $this->assertSame(
            $activity['summary'][0]['count'],
            array_sum(array_column($barbers, 'appointment_count')),
        );
    }

    public function test_carga_operativa_respeta_filtros_y_aislamiento_del_tenant(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        [$otherTenant] = $this->context(self::ZONE);
        $north = $this->branch($tenant, 'Norte');
        $south = $this->branch($tenant, 'Sur');
        $luis = $this->barber($tenant, 'Luis');
        $ana = $this->barber($tenant, 'Ana');
        $customer = $this->customer($tenant, 'Paula');
        $service = $this->service($tenant, 'Corte');
        $this->appointment($tenant, $north, $luis, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $south, $ana, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 19:00', $service);
        $this->appointment(
            $otherTenant,
            $this->branch($otherTenant, 'Externa'),
            $this->barber($otherTenant, 'Foráneo'),
            $this->customer($otherTenant, 'Ajena'),
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 18:00',
            $this->service($otherTenant, 'Corte'),
        );

        $all = $this->activity($this->open($owner, $tenant));
        $this->assertSame(['Ana Pérez', 'Luis Pérez'], array_keys($this->workloadByName($all['workload']['by_barber'])));
        $this->assertSame(['Norte', 'Sur'], array_keys($this->workloadByName($all['workload']['by_branch'])));

        $byBranch = $this->activity($this->open($owner, $tenant, ['branch' => $north->public_id]));
        $this->assertSame(['Norte'], array_keys($this->workloadByName($byBranch['workload']['by_branch'])));
        $this->assertSame(['Luis Pérez'], array_keys($this->workloadByName($byBranch['workload']['by_barber'])));

        $byBarber = $this->activity($this->open($owner, $tenant, ['barber' => $ana->public_id]));
        $this->assertSame(['Ana Pérez'], array_keys($this->workloadByName($byBarber['workload']['by_barber'])));
        $this->assertSame(['Sur'], array_keys($this->workloadByName($byBarber['workload']['by_branch'])));
    }

    public function test_carga_operativa_solo_enlaza_filtros_autorizados(): void
    {
        [$tenant, $owner] = $this->context(self::ZONE);
        $staff = $this->createMember($tenant, 'staff');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Rita');
        $service = $this->service($tenant, 'Corte');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $ownerActivity = $this->activity($this->open($owner, $tenant));
        $this->assertNotNull($ownerActivity['workload']['by_barber'][0]['href']);
        $this->assertNotNull($ownerActivity['workload']['by_branch'][0]['href']);

        $staffActivity = $this->activity($this->open($staff, $tenant));
        $this->assertNull($staffActivity['workload']['by_barber'][0]['href']);
        $this->assertNotNull($staffActivity['workload']['by_branch'][0]['href']);
        $this->assertSame([], $staffActivity['options']['barbers']);
        $this->assertNotSame([], $staffActivity['options']['branches']);

        $barberUser = $this->createMember($tenant, 'barber');
        $ownBarber = $this->barber($tenant, 'Propio', $barberUser);
        $this->appointment($tenant, $branch, $ownBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 19:00', $service);

        $barberActivity = $this->activity($this->open($barberUser, $tenant));
        $this->assertSame('own_barber', $barberActivity['scope']);
        $this->assertSame(['Propio Pérez'], array_keys($this->workloadByName($barberActivity['workload']['by_barber'])));
        $this->assertNull($barberActivity['workload']['by_barber'][0]['href']);
        $this->assertNull($barberActivity['workload']['by_branch'][0]['href']);
    }

    /** @param array{tenant: Tenant, user: User} $context */
    private function context(string $timezone): array
    {
        $tenant = $this->createTenant('Actividad '.Str()->random(4));
        $tenant->forceFill(['timezone' => $timezone])->saveQuietly();

        return [$tenant, $this->createMember($tenant, 'owner')];
    }

    private function branch(Tenant $tenant, string $name = 'Central', ?string $timezone = null): Branch
    {
        return Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'timezone' => $timezone,
        ]);
    }

    private function barber(Tenant $tenant, string $name = 'Luis', ?User $user = null): Barber
    {
        return Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $name,
            'last_name' => 'Pérez',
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
        ?string $localEvent = null,
        ?string $timezone = null,
    ): Appointment {
        $zone = $timezone ?? self::ZONE;
        $start = CarbonImmutable::parse($localStart, $zone)->utc();
        $end = $start->addMinutes(30);
        $event = $localEvent === null ? null : CarbonImmutable::parse($localEvent, $zone)->utc();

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
            'local_timezone' => $zone,
            'currency_code' => 'DOP',
            'cancelled_at_utc' => $status === Appointment::STATUS_CANCELLED ? $event : null,
            'completed_at_utc' => $status === Appointment::STATUS_COMPLETED ? $event : null,
            'no_show_at_utc' => $status === Appointment::STATUS_NO_SHOW ? $event : null,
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

    private function open(User $user, Tenant $tenant, array $query = []): TestResponse
    {
        $url = $this->tenantPath($tenant, 'actividad');

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAsTenant($user, $tenant)->get($url);
    }

    private function activity(TestResponse $response): array
    {
        return $response->inertiaProps('activity');
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function workloadByName(array $rows): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[(string) $row['name']] = $row;
        }

        return $indexed;
    }

    /** @param array<int, array{key: string, count: int}> $summary */
    private function summaryCounts(array $summary): array
    {
        $counts = [];

        foreach ($summary as $entry) {
            $counts[$entry['key']] = $entry['count'];
        }

        return $counts;
    }

    /** @param array<int, array<string, mixed>> $items */
    private function sectionCounts(array $items): array
    {
        $counts = [];

        foreach (array_column($items, 'section') as $section) {
            $counts[$section] = ($counts[$section] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }
}
