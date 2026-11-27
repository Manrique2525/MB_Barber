<?php

namespace Tests\Feature\Agenda;

use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32F01ServiceBuffersHttpTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_http_creation_persists_non_zero_buffers(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01');

        $service = $this->createServiceViaHttp($tenant, $user, 'Corte con buffers', 5, 15);

        $this->assertSame(5, (int) $service->buffer_before_minutes);
        $this->assertSame(15, (int) $service->buffer_after_minutes);
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'tenant_id' => $tenant->id,
            'buffer_before_minutes' => 5,
            'buffer_after_minutes' => 15,
        ]);
    }

    public function test_http_update_persists_non_zero_buffers(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01');
        $service = $this->createServiceViaHttp($tenant, $user, 'Servicio original', 0, 0);

        $this->actingAsTenant($user, $tenant)->put(
            $this->tenantPath($tenant, 'services/'.$service->public_id),
            [
                'name' => 'Servicio original',
                'duration_minutes' => 50,
                'buffer_before_minutes' => 10,
                'buffer_after_minutes' => 20,
                'price' => '200.00',
            ],
        )->assertRedirect($this->tenantPath($tenant, 'services'));

        $service->refresh();

        $this->assertSame(10, (int) $service->buffer_before_minutes);
        $this->assertSame(20, (int) $service->buffer_after_minutes);
        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'buffer_before_minutes' => 10,
            'buffer_after_minutes' => 20,
        ]);
    }

    public function test_http_update_persists_zero_buffers(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01');
        $service = $this->createServiceViaHttp($tenant, $user, 'Servicio con buffers', 7, 11);

        $this->actingAsTenant($user, $tenant)->put(
            $this->tenantPath($tenant, 'services/'.$service->public_id),
            [
                'name' => 'Servicio con buffers',
                'duration_minutes' => 45,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'price' => '125.50',
            ],
        )->assertRedirect($this->tenantPath($tenant, 'services'));

        $service->refresh();

        $this->assertNotNull($service->buffer_before_minutes);
        $this->assertNotNull($service->buffer_after_minutes);
        $this->assertSame(0, (int) $service->buffer_before_minutes);
        $this->assertSame(0, (int) $service->buffer_after_minutes);
    }

    public function test_http_creation_rejects_out_of_range_buffers(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01');

        $this->actingAsTenant($user, $tenant)->post($this->tenantPath($tenant, 'services'), [
            'name' => 'Servicio inválido',
            'duration_minutes' => 45,
            'buffer_before_minutes' => 481,
            'buffer_after_minutes' => -1,
            'price' => '125.50',
        ])->assertSessionHasErrors(['buffer_before_minutes', 'buffer_after_minutes']);

        $this->assertDatabaseCount('services', 0);
    }

    public function test_http_update_rejects_invalid_buffers_without_partial_changes(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01');
        $service = $this->createServiceViaHttp($tenant, $user, 'Servicio original', 5, 15);

        $this->actingAsTenant($user, $tenant)->put(
            $this->tenantPath($tenant, 'services/'.$service->public_id),
            [
                'name' => 'Servicio modificado inválido',
                'duration_minutes' => 60,
                'buffer_before_minutes' => 999,
                'buffer_after_minutes' => -5,
                'price' => '999.00',
            ],
        )->assertSessionHasErrors(['buffer_before_minutes', 'buffer_after_minutes']);

        $service->refresh();

        $this->assertSame('Servicio original', $service->name);
        $this->assertSame(45, (int) $service->duration_minutes);
        $this->assertSame(12550, (int) $service->price_minor);
        $this->assertSame(5, (int) $service->buffer_before_minutes);
        $this->assertSame(15, (int) $service->buffer_after_minutes);
    }

    public function test_buffers_cannot_be_updated_on_foreign_tenant_service(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01-iso');
        [$otherTenant, $otherUser] = $this->ownerContext('Otro F01', 'otro-f01-iso');
        $foreign = $this->createServiceViaHttp($otherTenant, $otherUser, 'Servicio ajeno', 3, 4);

        $this->actingAsTenant($user, $tenant)->put(
            $this->tenantPath($tenant, 'services/'.$foreign->public_id),
            [
                'name' => 'Intento cross-tenant',
                'duration_minutes' => 45,
                'buffer_before_minutes' => 100,
                'buffer_after_minutes' => 200,
                'price' => '125.50',
            ],
        )->assertNotFound();

        $foreign->refresh();

        $this->assertSame(3, (int) $foreign->buffer_before_minutes);
        $this->assertSame(4, (int) $foreign->buffer_after_minutes);
    }

    public function test_http_buffer_update_preserves_other_service_attributes(): void
    {
        [$tenant, $user] = $this->ownerContext('Acme F01', 'acme-f01');
        $service = $this->createServiceViaHttp($tenant, $user, 'Servicio base', 0, 0);

        $this->actingAsTenant($user, $tenant)->put(
            $this->tenantPath($tenant, 'services/'.$service->public_id),
            [
                'name' => 'Servicio base',
                'duration_minutes' => 45,
                'buffer_before_minutes' => 6,
                'buffer_after_minutes' => 9,
                'price' => '125.50',
            ],
        )->assertRedirect($this->tenantPath($tenant, 'services'));

        $service->refresh();

        $this->assertSame(45, (int) $service->duration_minutes);
        $this->assertSame(12550, (int) $service->price_minor);
        $this->assertTrue($service->tax_included);
        $this->assertTrue($service->is_active);
        $this->assertSame(6, (int) $service->buffer_before_minutes);
        $this->assertSame(9, (int) $service->buffer_after_minutes);
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(string $name, string $slug): array
    {
        $tenant = $this->createTenant($name, $slug);
        $user = $this->createMember($tenant);

        return [$tenant, $user];
    }

    private function createServiceViaHttp(Tenant $tenant, User $user, string $name, int $before, int $after): Service
    {
        $this->actingAsTenant($user, $tenant)->post($this->tenantPath($tenant, 'services'), [
            'name' => $name,
            'description' => 'Servicio de prueba F-01.',
            'duration_minutes' => 45,
            'buffer_before_minutes' => $before,
            'buffer_after_minutes' => $after,
            'price' => '125.50',
            'tax_included' => true,
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'services'));

        return Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('name', $name)
            ->firstOrFail();
    }
}
