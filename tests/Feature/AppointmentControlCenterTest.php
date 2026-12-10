<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentIncident;
use App\Models\AppointmentService;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class AppointmentControlCenterTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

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

    public function test_compone_control_con_citas_pulso_carga_incidencias_y_accesos(): void
    {
        [$tenant, $owner] = $this->context();
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $customer = $this->customer($tenant, 'Ana');
        $service = $this->service($tenant, 'Corte');

        $checkedIn = $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CHECKED_IN, '2026-11-28 10:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_IN_SERVICE, '2026-11-28 11:00', $service);
        $this->appointment($tenant, $branch, $barber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 12:00', $service);

        AppointmentIncident::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $checkedIn->id,
            'reported_by_user_id' => $owner->id,
            'type' => AppointmentIncident::TYPE_DELAY,
            'description' => 'El cliente llegó tarde.',
        ]);

        $control = $this->control($this->open($owner, $tenant));

        $this->assertTrue($control['available']);
        $this->assertSame(3, $control['items']['total']);
        $this->assertNotEmpty($control['activity_summary']);
        $this->assertSame(1, $control['live']['in_service']);
        $this->assertCount(1, $control['incidents']['open']);
        $this->assertSame('Ana Prueba', $control['incidents']['open'][0]['appointment']['customer']);
        $this->assertSame('Luis Pérez', $control['workload']['by_barber'][0]['name']);
        $this->assertStringContainsString('/actividad', implode(' ', array_column($control['context_links'], 'href')));
        $this->assertStringContainsString('/atencion-citas', implode(' ', array_column($control['context_links'], 'href')));
        $this->assertStringContainsString('El pulso, la carga de trabajo', $control['notice']);
    }

    public function test_respeta_filtros_de_sucursal_y_barbero_en_las_fuentes_integradas(): void
    {
        [$tenant, $owner] = $this->context();
        $central = $this->branch($tenant, 'Central');
        $north = $this->branch($tenant, 'Norte');
        $selectedBarber = $this->barber($tenant, 'Luis');
        $otherBarber = $this->barber($tenant, 'Marco');
        $customer = $this->customer($tenant, 'Beto');
        $service = $this->service($tenant, 'Afeitado');

        $selected = $this->appointment($tenant, $central, $selectedBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $other = $this->appointment($tenant, $central, $otherBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $north, $selectedBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        AppointmentIncident::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $other->id,
            'reported_by_user_id' => $owner->id,
            'type' => AppointmentIncident::TYPE_OTHER,
            'description' => 'Incidencia de otro barbero.',
        ]);

        $control = $this->control($this->open($owner, $tenant, [
            'branch' => $central->public_id,
            'barber' => $selectedBarber->public_id,
        ]));

        $this->assertSame(1, $control['items']['total']);
        $this->assertSame($selected->public_id, $control['items']['data'][0]['public_id']);
        $this->assertSame([], $control['incidents']['open']);
        $this->assertSame(['Luis Pérez'], array_column($control['workload']['by_barber'], 'name'));
        $this->assertSame($central->public_id, $control['filters']['branch']);
        $this->assertSame($selectedBarber->public_id, $control['filters']['barber']);

        $careLink = collect($control['context_links'])->firstWhere('key', 'care');
        $this->assertNotNull($careLink);
        $this->assertStringContainsString($central->public_id, $careLink['href']);
        $this->assertStringContainsString($selectedBarber->public_id, $careLink['href']);
    }

    public function test_barbero_solo_recibe_su_agenda_en_el_centro_de_control(): void
    {
        [$tenant] = $this->context();
        $branch = $this->branch($tenant);
        $barberUser = $this->createMember($tenant, 'barber');
        $ownBarber = $this->barber($tenant, 'Luis', $barberUser);
        $otherBarber = $this->barber($tenant, 'Marco');
        $customer = $this->customer($tenant, 'Carla');
        $service = $this->service($tenant, 'Corte');

        $own = $this->appointment($tenant, $branch, $ownBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);
        $this->appointment($tenant, $branch, $otherBarber, $customer, Appointment::STATUS_CONFIRMED, '2026-11-28 18:00', $service);

        $control = $this->control($this->open($barberUser, $tenant));

        $this->assertSame('own_barber', $control['scope']);
        $this->assertSame(1, $control['items']['total']);
        $this->assertSame($own->public_id, $control['items']['data'][0]['public_id']);
        $this->assertSame(['Luis Pérez'], array_column($control['workload']['by_barber'], 'name'));
    }

    private function context(string $timezone = self::ZONE): array
    {
        $tenant = $this->createTenant('Control '.Str::random(4));
        $tenant->forceFill(['timezone' => $timezone])->saveQuietly();

        return [$tenant, $this->createMember($tenant, 'owner')];
    }

    private function branch(Tenant $tenant, string $name = 'Central'): Branch
    {
        return Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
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
    ): Appointment {
        $start = CarbonImmutable::parse($localStart, self::ZONE)->utc();
        $end = $start->addMinutes(30);
        $event = $localEvent === null ? null : CarbonImmutable::parse($localEvent, self::ZONE)->utc();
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
            'local_timezone' => self::ZONE,
            'currency_code' => 'DOP',
            'total_price_minor' => 150000,
            'notes' => 'Nota de control registrada.',
            'confirmed_at_utc' => $confirmed,
            'checked_in_at_utc' => $checkedIn,
            'in_service_at_utc' => $inService,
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
        $url = $this->tenantPath($tenant, 'control-citas');

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAsTenant($user, $tenant)->get($url);
    }

    private function control(TestResponse $response): array
    {
        return $response->inertiaProps('control');
    }
}
