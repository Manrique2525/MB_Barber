<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class AppointmentCareTest extends TestCase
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

    public function test_lista_citas_reales_del_dia_con_resumen_y_servicios(): void
    {
        [$tenant, $owner] = $this->context();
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

        $care = $this->care($this->open($owner, $tenant));

        $this->assertTrue($care['available']);
        $this->assertSame([
            'all' => 6,
            'attention' => 2,
            'upcoming' => 1,
            'in_service' => 0,
            'completed' => 1,
            'cancelled' => 1,
            'no_show' => 1,
        ], $this->summaryCounts($care['summary']));
        $this->assertSame(6, $care['items']['total']);
        $this->assertCount(6, $care['items']['data']);
        $this->assertSame(3, count(array_filter(
            $care['items']['data'],
            fn (array $item): bool => $item['pending_services'] === ['Corte'],
        )));
        $this->assertSame('Ana Prueba', $care['items']['data'][0]['customer']['display_name']);
    }

    public function test_filtra_citas_por_fecha_local(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Beto');
        $service = $this->service($tenant, 'Afeitado');

        $sameDay = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-29 18:00', $service);

        $care = $this->care($this->open($owner, $tenant));

        $this->assertSame(1, $care['items']['total']);
        $this->assertSame($sameDay->public_id, $care['items']['data'][0]['public_id']);
    }

    public function test_filtra_citas_por_sucursal(): void
    {
        [$tenant, $owner] = $this->context();
        $central = $this->branch($tenant, 'Central');
        $north = $this->branch($tenant, 'Norte');
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Carla');
        $service = $this->service($tenant, 'Corte');

        $selected = $this->appointment($tenant, $central, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $north, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $care = $this->care($this->open($owner, $tenant, ['branch' => $central->public_id]));

        $this->assertSame(1, $care['items']['total']);
        $this->assertSame($selected->public_id, $care['items']['data'][0]['public_id']);
        $this->assertSame($central->public_id, $care['filters']['branch']);
    }

    public function test_filtra_citas_por_barbero(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $selectedBarber = $this->barber($tenant, 'Luis');
        $otherBarber = $this->barber($tenant, 'Marco');
        $customer = $this->customer($tenant, 'Diana');
        $service = $this->service($tenant, 'Corte');

        $selected = $this->appointment($tenant, $branch, $selectedBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $otherBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $care = $this->care($this->open($owner, $tenant, ['barber' => $selectedBarber->public_id]));

        $this->assertSame(1, $care['items']['total']);
        $this->assertSame($selected->public_id, $care['items']['data'][0]['public_id']);
    }

    public function test_filtra_citas_por_estado_real(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Elena');
        $service = $this->service($tenant, 'Corte');

        $confirmed = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CHECKED_IN, '2026-11-28 18:00', $service);

        $care = $this->care($this->open($owner, $tenant, ['status' => Appointment::STATUS_CONFIRMED]));

        $this->assertSame(1, $care['items']['total']);
        $this->assertSame($confirmed->public_id, $care['items']['data'][0]['public_id']);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $care['items']['data'][0]['status']);
    }

    public function test_filtra_citas_por_horario_local(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Félix');
        $service = $this->service($tenant, 'Corte');

        $afternoon = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 15:30', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 20:00', $service);

        $care = $this->care($this->open($owner, $tenant, ['time_window' => 'afternoon']));

        $this->assertSame(1, $care['items']['total']);
        $this->assertSame($afternoon->public_id, $care['items']['data'][0]['public_id']);
        $this->assertSame('15:30', $care['items']['data'][0]['time']);
    }

    public function test_usuario_no_autenticado_no_puede_consultar_el_centro(): void
    {
        [$tenant] = $this->context();

        $this->get($this->tenantPath($tenant, 'atencion-citas'))->assertRedirect('/login');
    }

    public function test_aislamiento_multi_tenant_en_listado_y_detalle(): void
    {
        [$tenant, $owner] = $this->context();
        [$otherTenant] = $this->context();
        $otherBranch = $this->branch($otherTenant);
        $otherBarber = $this->barber($otherTenant);
        $otherCustomer = $this->customer($otherTenant, 'Foráneo');
        $otherService = $this->service($otherTenant, 'Corte');
        $foreign = $this->appointment(
            $otherTenant,
            $otherBranch,
            $otherBarber,
            $otherCustomer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 18:00',
            $otherService,
        );

        $care = $this->care($this->open($owner, $tenant));
        $this->assertSame(0, $care['items']['total']);

        $response = $this->open($owner, $tenant, ['appointment' => $foreign->public_id]);
        $response->assertSessionHasErrors('appointment');
        $errors = app('session.store')->get('errors');
        $this->assertStringContainsString(
            'La cita seleccionada no está disponible en este espacio.',
            json_encode($errors->get('appointment'), JSON_UNESCAPED_UNICODE),
        );
    }

    public function test_identificadores_manipulados_de_sucursal_y_barbero_son_rechazados(): void
    {
        [$tenant, $owner] = $this->context();
        [$otherTenant] = $this->context();
        $foreignBranch = $this->branch($otherTenant);
        $foreignBarber = $this->barber($otherTenant);

        $this->open($owner, $tenant, ['branch' => $foreignBranch->public_id])
            ->assertSessionHasErrors('branch');
        $this->open($owner, $tenant, ['barber' => $foreignBarber->public_id])
            ->assertSessionHasErrors('barber');
    }

    public function test_filtros_invalidos_producen_errores_explicitos(): void
    {
        [$tenant, $owner] = $this->context();

        $this->open($owner, $tenant, ['status' => 'inventado'])
            ->assertSessionHasErrors('status');
        $this->open($owner, $tenant, ['time_window' => 'madrugada'])
            ->assertSessionHasErrors('time_window');
        $this->open($owner, $tenant, ['date' => '28-11-2026'])
            ->assertSessionHasErrors('date');
    }

    public function test_barbero_solo_ve_su_agenda_y_no_puede_filtrar_sucursal(): void
    {
        [$tenant] = $this->context();
        $branch = $this->branch($tenant);
        $barberUser = $this->createMember($tenant, 'barber');
        $ownBarber = $this->barber($tenant, 'Luis', $barberUser);
        $otherBarber = $this->barber($tenant, 'Marco');
        $customer = $this->customer($tenant, 'Gloria');
        $service = $this->service($tenant, 'Corte');

        $own = $this->appointment($tenant, $branch, $ownBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $otherBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $care = $this->care($this->open($barberUser, $tenant));

        $this->assertSame('own_barber', $care['scope']);
        $this->assertSame(1, $care['items']['total']);
        $this->assertSame($own->public_id, $care['items']['data'][0]['public_id']);
        $this->open($barberUser, $tenant, ['branch' => $branch->public_id])
            ->assertSessionHasErrors('branch');
    }

    public function test_transiciones_validas_estan_deshabilitadas_por_ausencia_de_rutas(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Hugo');
        $service = $this->service($tenant, 'Corte');
        $pending = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_PENDING, '2026-11-28 18:00', $service);
        $confirmed = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $pendingItem = $this->care($this->open($owner, $tenant, ['appointment' => $pending->public_id]))['items']['data'][0];
        $confirmedItem = $this->care($this->open($owner, $tenant, ['appointment' => $confirmed->public_id]))['items']['data'][0];

        $this->assertSame(
            'El sistema no expone una ruta HTTP para confirmar citas; D-AR-08 continúa sin implementación.',
            $this->action($pendingItem, 'confirm')['reason'],
        );
        $this->assertSame(
            'La cita no está en un estado compatible con esta acción.',
            $this->action($pendingItem, 'check_in')['reason'],
        );
        $this->assertSame(
            'El sistema no expone una ruta HTTP para registrar llegadas; D-AR-08 continúa sin implementación.',
            $this->action($confirmedItem, 'check_in')['reason'],
        );
        $this->assertSame(
            'El sistema no expone una ruta HTTP para cancelar citas; D-AR-14 continúa sin implementación.',
            $this->action($confirmedItem, 'cancel')['reason'],
        );
        $this->assertSame(
            'El sistema no expone una ruta HTTP para marcar no asistencia; D-AR-15 continúa sin implementación.',
            $this->action($confirmedItem, 'mark_no_show')['reason'],
        );
    }

    public function test_finalizar_atencion_solo_aparece_desde_en_servicio_aunque_no_exista_ruta(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Iris');
        $service = $this->service($tenant, 'Corte');
        $inService = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_IN_SERVICE, '2026-11-28 10:00', $service);
        $confirmed = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $inServiceItem = $this->care($this->open($owner, $tenant, ['appointment' => $inService->public_id]))['items']['data'][0];
        $confirmedItem = $this->care($this->open($owner, $tenant, ['appointment' => $confirmed->public_id]))['items']['data'][0];

        $this->assertSame(
            'El sistema no expone una ruta HTTP para finalizar atenciones; D-AR-08 continúa sin implementación.',
            $this->action($inServiceItem, 'complete')['reason'],
        );
        $this->assertSame(
            'La cita no está en un estado compatible con esta acción.',
            $this->action($confirmedItem, 'complete')['reason'],
        );
    }

    public function test_acciones_repetidas_no_modifican_la_cita(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Jorge');
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $first = $this->care($this->open($owner, $tenant, ['appointment' => $appointment->public_id]));
        $second = $this->care($this->open($owner, $tenant, ['appointment' => $appointment->public_id]));

        $this->assertSame($first['items']['data'][0]['status'], $second['items']['data'][0]['status']);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $appointment->fresh()->status);
        $this->assertSame(0, DB::table('appointment_status_histories')->where('tenant_id', $tenant->id)->count());
    }

    public function test_no_existen_mutaciones_no_autorizadas(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Karla');
        $service = $this->service($tenant, 'Corte');
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $appointmentsBefore = DB::table('appointments')->count();
        $historiesBefore = DB::table('appointment_status_histories')->where('tenant_id', $tenant->id)->count();
        $ledgerBefore = DB::table('loyalty_ledger_entries')->where('tenant_id', $tenant->id)->count();

        $care = $this->care($this->open($owner, $tenant));
        $actions = array_merge(...array_column($care['items']['data'], 'actions'));

        $this->assertSame([], array_values(array_filter(
            $actions,
            fn (array $action): bool => $action['enabled'] === true && $action['method'] !== 'GET',
        )));
        $this->assertSame($appointmentsBefore, DB::table('appointments')->count());
        $this->assertSame($historiesBefore, DB::table('appointment_status_histories')->where('tenant_id', $tenant->id)->count());
        $this->assertSame($ledgerBefore, DB::table('loyalty_ledger_entries')->where('tenant_id', $tenant->id)->count());
    }

    public function test_cita_sin_cliente_muestra_estado_opcional_y_accion_deshabilitada(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, null, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $care = $this->care($this->open($owner, $tenant, ['appointment' => $appointment->public_id]));
        $item = $care['items']['data'][0];

        $this->assertNull($item['customer']);
        $this->assertSame('La cita no tiene un cliente asociado.', $this->action($item, 'view_customer')['reason']);
        $this->assertSame('La cita no tiene un cliente asociado.', $this->action($item, 'view_profile_360')['reason']);
    }

    public function test_respeta_zona_horaria_de_sucursal_y_tenant_segun_f03(): void
    {
        [$tenant, $owner] = $this->context();
        $tokyo = $this->branch($tenant, 'Tokio', 'Asia/Tokyo');
        $fallback = $this->branch($tenant, 'Central');
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Lucía');
        $service = $this->service($tenant, 'Corte');

        $tokyoAppointment = $this->appointment(
            $tenant,
            $tokyo,
            $barber,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 09:00',
            $service,
            null,
            'Asia/Tokyo',
        );
        $tenantAppointment = $this->appointment(
            $tenant,
            $fallback,
            $barber,
            $customer,
            Appointment::STATUS_CONFIRMED,
            '2026-11-28 09:00',
            $service,
        );

        $care = $this->care($this->open($owner, $tenant));
        $items = [];
        foreach ($care['items']['data'] as $item) {
            $items[$item['public_id']] = $item;
        }

        $this->assertSame('Asia/Tokyo', $items[$tokyoAppointment->public_id]['timezone']);
        $this->assertSame('branch', $items[$tokyoAppointment->public_id]['timezone_origin']);
        $this->assertSame('09:00', $items[$tokyoAppointment->public_id]['time']);
        $this->assertSame(self::ZONE, $items[$tenantAppointment->public_id]['timezone']);
        $this->assertSame('tenant', $items[$tenantAppointment->public_id]['timezone_origin']);
    }

    public function test_navegacion_al_perfil_360_usa_ruta_real_del_cliente(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Marta');
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $care = $this->care($this->open($owner, $tenant, ['appointment' => $appointment->public_id]));
        $action = $this->action($care['items']['data'][0], 'view_profile_360');

        $this->assertTrue($action['enabled']);
        $this->assertSame('GET', $action['method']);
        $this->assertStringContainsString('/app/'.$tenant->slug.'/customers/'.$customer->public_id, $action['href']);
    }

    public function test_venta_relacionada_es_no_disponible_sin_modulo_real(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Néstor');
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_COMPLETED, '2026-11-28 09:00', $service, '2026-11-28 09:30');

        $care = $this->care($this->open($owner, $tenant, ['appointment' => $appointment->public_id]));
        $action = $this->action($care['items']['data'][0], 'view_sale');

        $this->assertFalse($action['enabled']);
        $this->assertNull($action['href']);
        $this->assertSame(
            'No existen ventas, pagos, descuentos ni reembolsos registrados en el sistema.',
            $action['reason'],
        );
    }

    public function test_estado_vacio_cuando_no_hay_citas(): void
    {
        [$tenant, $owner] = $this->context();

        $care = $this->care($this->open($owner, $tenant));

        $this->assertSame(0, $care['items']['total']);
        $this->assertSame([], $care['items']['data']);
        $this->assertSame(0, $care['summary'][0]['count']);
    }

    public function test_paginacion_respeta_tamano_solicitado(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Paula');
        $service = $this->service($tenant, 'Corte');

        for ($index = 0; $index < 17; $index++) {
            $hour = 8 + intdiv($index, 2);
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

        $care = $this->care($this->open($owner, $tenant, ['per_page' => 15]));

        $this->assertSame(17, $care['items']['total']);
        $this->assertSame(15, $care['items']['per_page']);
        $this->assertCount(15, $care['items']['data']);
        $this->assertSame(2, $care['items']['last_page']);
    }

    public function test_regresion_de_agenda_no_crea_citas_al_consultar(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Queta');
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $before = DB::table('appointments')->count();
        $care = $this->care($this->open($owner, $tenant));
        $after = DB::table('appointments')->count();

        $this->assertSame($before, $after);
        $this->assertSame($appointment->public_id, $care['items']['data'][0]['public_id']);
        $this->assertFalse(Route::has('app.appointments.care.store'));
        $this->assertFalse(Route::has('app.appointments.care.update'));
        $this->assertFalse(Route::has('app.appointments.care.destroy'));
    }

    private function context(string $timezone = self::ZONE): array
    {
        $tenant = $this->createTenant('Atención '.Str::random(4));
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
        ?Customer $customer,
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
        $confirmed = in_array($status, [
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_CHECKED_IN,
            Appointment::STATUS_IN_SERVICE,
            Appointment::STATUS_COMPLETED,
        ], true) ? ($event ?? $start) : null;
        $checkedIn = in_array($status, [
            Appointment::STATUS_CHECKED_IN,
            Appointment::STATUS_IN_SERVICE,
            Appointment::STATUS_COMPLETED,
        ], true) ? ($event ?? $start) : null;
        $inService = in_array($status, [
            Appointment::STATUS_IN_SERVICE,
            Appointment::STATUS_COMPLETED,
        ], true) ? ($event ?? $start) : null;

        $appointment = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'customer_id' => $customer?->id,
            'status' => $status,
            'start_at_utc' => $start,
            'end_at_utc' => $end,
            'occupied_start_at_utc' => $start,
            'occupied_end_at_utc' => $end,
            'local_timezone' => $zone,
            'currency_code' => 'DOP',
            'total_price_minor' => 150000,
            'notes' => 'Nota de atención registrada.',
            'confirmed_at_utc' => $confirmed,
            'checked_in_at_utc' => $checkedIn,
            'in_service_at_utc' => $inService,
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
            'duration_minutes_snapshot' => 30,
        ]);

        return $appointment;
    }

    private function open(User $user, Tenant $tenant, array $query = []): TestResponse
    {
        $url = $this->tenantPath($tenant, 'atencion-citas');

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAsTenant($user, $tenant)->get($url);
    }

    private function care(TestResponse $response): array
    {
        return $response->inertiaProps('care');
    }

    private function action(array $item, string $key): array
    {
        foreach ($item['actions'] as $action) {
            if ($action['key'] === $key) {
                return $action;
            }
        }

        $this->fail('No se encontró la acción '.$key);
    }

    private function summaryCounts(array $summary): array
    {
        $counts = [];

        foreach ($summary as $entry) {
            $counts[$entry['key']] = $entry['count'];
        }

        return $counts;
    }
}
