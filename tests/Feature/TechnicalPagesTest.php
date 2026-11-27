<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class TechnicalPagesTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_home_page_renders_the_inertia_welcome_component(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('appName', 'MB Barber')
            ->where('canViewSystemStatus', false)
            ->has('stack')
        );
    }

    public function test_guest_cannot_view_the_system_status_page(): void
    {
        $this->get('/sistema')->assertRedirect('/login');
    }

    public function test_owner_can_view_real_system_status_without_sensitive_details(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant);

        $this->actingAsTenant($owner, $tenant)
            ->get('/sistema')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SystemStatus')
                ->where('environment.php', PHP_VERSION)
                ->where('environment.databaseConnection', 'mysql')
                ->where('canViewSystemStatus', true)
                ->where('environment.databaseOk', true)
                ->where('environment.migrationsOk', true)
                ->has('checks', 7)
                ->missing('environment.databaseHost')
                ->missing('environment.databaseUsername')
            );
    }

    public function test_staff_cannot_view_the_system_status_page(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        $this->actingAsTenant($staff, $tenant)->get('/sistema')->assertForbidden();
    }

    public function test_unknown_route_renders_the_inertia_error_page(): void
    {
        $response = $this->get('/ruta-inexistente');

        $response->assertNotFound();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
        );
    }
}
