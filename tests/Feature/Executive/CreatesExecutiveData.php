<?php

namespace Tests\Feature\Executive;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

trait CreatesExecutiveData
{
    /** @return array{tenant: Tenant, admin: User} */
    private function executiveSetup(): array
    {
        app(TenantContext::class)->clear();

        $tenant = $this->createTenant('Ejecutivo real', 'ejecutivo-'.Str::lower(Str::random(6)));
        $tenant->forceFill(['timezone' => 'Asia/Tokyo'])->save();
        $admin = $this->createMember($tenant, 'owner');
        app(TenantContext::class)->setTenant($tenant);

        return ['tenant' => $tenant, 'admin' => $admin];
    }

    private function executiveBranch(Tenant $tenant, string $name = 'Sucursal Centro'): Branch
    {
        return Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'timezone' => 'Asia/Tokyo',
        ]);
    }

    private function executiveBarber(Tenant $tenant, string $firstName = 'Ana'): Barber
    {
        return Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $firstName,
            'last_name' => 'Barbero',
        ]);
    }

    private function executiveService(Tenant $tenant, string $name = 'Corte'): Service
    {
        return Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
        ]);
    }

    private function executiveCustomer(Tenant $tenant, string $firstName = 'Cliente', string $createdAt = '2026-10-01 10:00:00'): Customer
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $firstName,
            'last_name' => 'Real',
        ]);

        $customer->forceFill([
            'created_at' => CarbonImmutable::parse($createdAt, 'Asia/Tokyo')->utc(),
        ])->save();

        return $customer->refresh();
    }

    private function executiveAppointment(
        Tenant $tenant,
        Branch $branch,
        Barber $barber,
        Customer $customer,
        string $localStart,
        string $status = Appointment::STATUS_COMPLETED,
    ): Appointment {
        $start = CarbonImmutable::parse($localStart, 'Asia/Tokyo')->utc();

        return Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'start_at_utc' => $start,
            'end_at_utc' => $start->addMinutes(30),
            'occupied_start_at_utc' => $start,
            'occupied_end_at_utc' => $start->addMinutes(30),
            'local_timezone' => 'Asia/Tokyo',
            'completed_at_utc' => $status === Appointment::STATUS_COMPLETED ? $start->addMinutes(30) : null,
            'cancelled_at_utc' => $status === Appointment::STATUS_CANCELLED ? $start : null,
            'no_show_at_utc' => $status === Appointment::STATUS_NO_SHOW ? $start : null,
        ]);
    }

    private function executiveAttachService(Tenant $tenant, Appointment $appointment, Service $service, string $name, int $sortOrder = 1): AppointmentService
    {
        return AppointmentService::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'service_id' => $service->id,
            'sort_order' => $sortOrder,
            'service_name_snapshot' => $name,
        ]);
    }

    private function executiveQuery(array $overrides = []): string
    {
        return http_build_query(array_merge([
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
            'branch' => 'all',
            'barber' => 'all',
            'service' => 'all',
            'status' => 'all',
            'per_page' => 15,
            'report' => 'summary',
        ], $overrides));
    }
}
