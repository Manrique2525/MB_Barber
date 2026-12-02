<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\TenantSlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class TenantSettingsTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_owner_can_update_name_and_slug_and_the_old_slug_becomes_an_alias(): void
    {
        $tenant = $this->createTenant('Nombre Anterior', 'slug-inicial');
        $user = $this->createMember($tenant);

        $response = $this->actingAsTenant($user, $tenant)->put('/app/slug-inicial/settings', [
            'name' => 'Nombre Nuevo',
            'slug' => 'slug-nuevo',
        ]);

        $response->assertRedirect('/app/slug-nuevo/settings');
        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'Nombre Nuevo',
            'slug' => 'slug-nuevo',
        ]);
        $this->assertDatabaseHas('tenant_slugs', [
            'tenant_id' => $tenant->id,
            'slug' => 'slug-inicial',
            'state' => 'alias',
        ]);
    }

    public function test_every_reserved_slug_is_rejected(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $user = $this->createMember($tenant);

        foreach (config('tenant.reserved_slugs', []) as $slug) {
            $response = $this->actingAsTenant($user, $tenant)->put('/app/acme/settings', [
                'name' => 'Acme',
                'slug' => $slug,
            ]);

            $response->assertSessionHasErrors('slug');
        }

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'slug' => 'acme']);
    }

    public function test_slug_from_another_tenant_is_rejected(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $other = $this->createTenant('Otro', 'otro');
        $user = $this->createMember($tenant);

        $this->actingAsTenant($user, $tenant)->put('/app/acme/settings', [
            'name' => 'Acme',
            'slug' => $other->slug,
        ])->assertSessionHasErrors('slug');
    }

    public function test_an_alias_cannot_be_reassigned_to_another_tenant(): void
    {
        $tenant = $this->createTenant('Acme', 'alias-protegido');
        $other = $this->createTenant('Otro', 'otro');
        $user = $this->createMember($tenant);

        app(TenantSlugService::class)->registerCurrent($tenant, 'nuevo-slug');

        $this->actingAsTenant($user, $tenant);

        $this->expectException(ValidationException::class);

        app(TenantSlugService::class)->registerCurrent($other, 'alias-protegido');
    }

    public function test_admin_cannot_update_tenant_settings(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $admin = $this->createMember($tenant, 'admin');

        $this->actingAsTenant($admin, $tenant)->put('/app/acme/settings', [
            'name' => 'Acme',
            'slug' => 'acme',
        ])->assertForbidden();
    }

    public function test_owner_can_update_organization_timezone_with_partial_persistence_and_audit(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $tenant->update([
            'timezone' => 'America/Mexico_City',
            'currency_code' => 'MXN',
            'currency_scale' => 2,
        ]);
        $user = $this->createMember($tenant);

        $this->actingAsTenant($user, $tenant)->put('/app/acme/settings/timezone', [
            'timezone' => 'America/Bogota',
        ])->assertRedirect('/app/acme/settings');

        $tenant->refresh();
        $this->assertSame('America/Bogota', $tenant->timezone);
        $this->assertSame('Acme', $tenant->name);
        $this->assertSame('acme', $tenant->slug);
        $this->assertSame('MXN', $tenant->currency_code);
        $this->assertSame(2, $tenant->currency_scale);

        $log = AuditLog::query()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'tenant.settings.updated')
            ->where('module', 'tenant')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($tenant->id, $log->tenant_id);
        $this->assertSame('America/Mexico_City', $log->context['timezone']['previous']);
        $this->assertSame('America/Bogota', $log->context['timezone']['current']);
        $this->assertSame(['timezone'], $log->context['changed_fields']);
    }

    public function test_inherited_branches_resolve_the_new_timezone_and_own_branches_are_untouched(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $user = $this->createMember($tenant);

        $inherited = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sucursal heredada',
            'timezone' => null,
        ]);
        $own = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sucursal propia',
            'timezone' => 'America/Cancun',
        ]);

        $this->actingAsTenant($user, $tenant)->put('/app/acme/settings/timezone', [
            'timezone' => 'America/Bogota',
        ])->assertRedirect('/app/acme/settings');

        $inherited->refresh();
        $own->refresh();

        $this->assertNull($inherited->timezone);
        $this->assertSame('America/Cancun', $own->timezone);

        $resolver = app(TenantTimezoneResolver::class);
        $this->assertSame('America/Bogota', $resolver->resolve($tenant->fresh(), $inherited));
        $this->assertSame('America/Cancun', $resolver->resolve($tenant->fresh(), $own));
    }

    public function test_invalid_organization_timezone_is_rejected_without_persistence(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $user = $this->createMember($tenant);

        $this->actingAsTenant($user, $tenant)->put('/app/acme/settings/timezone', [
            'timezone' => 'Zona/No_Valida',
        ])->assertSessionHasErrors('timezone');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'timezone' => 'America/Mexico_City',
        ]);
    }

    public function test_empty_organization_timezone_is_normalized_to_utc(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $user = $this->createMember($tenant);

        $this->actingAsTenant($user, $tenant)->put('/app/acme/settings/timezone', [
            'timezone' => '   ',
        ])->assertRedirect('/app/acme/settings');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'timezone' => 'UTC',
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/acme/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.timezone', 'UTC')
            );
    }

    public function test_admin_cannot_update_organization_timezone(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $admin = $this->createMember($tenant, 'admin');

        $this->actingAsTenant($admin, $tenant)->put('/app/acme/settings/timezone', [
            'timezone' => 'America/Bogota',
        ])->assertForbidden();

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'timezone' => 'America/Mexico_City',
        ]);
    }
}
