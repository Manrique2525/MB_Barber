<?php

namespace Tests\Feature\Integration;

use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\CommissionRule;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class P1OperationsIntegrationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    public function test_organization_settings_timezone_and_branch_timezone_flow(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $this->actingAsTenant($owner, $tenant);

        $newSlug = 'org-'.$this->token();
        $this->put($this->tenantPath($tenant, 'settings'), [
            'name' => 'Organización integrada',
            'slug' => $newSlug,
        ])->assertRedirect($this->tenantPath($tenant->fresh(), 'settings'));

        $tenant->refresh();
        $this->assertSame('Organización integrada', $tenant->name);
        $this->assertSame($newSlug, $tenant->slug);
        $this->assertDatabaseHas('tenant_slugs', [
            'tenant_id' => $tenant->id,
            'slug' => $newSlug,
        ]);

        $this->put($this->tenantPath($tenant, 'settings/timezone'), [
            'timezone' => 'America/Bogota',
        ])->assertRedirect($this->tenantPath($tenant, 'settings'));

        $this->assertSame('America/Bogota', $tenant->fresh()->timezone);
        $this->assertTrue(AuditLog::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('action', 'tenant.settings.updated')
            ->where('module', 'tenant')
            ->exists());

        $this->post($this->tenantPath($tenant, 'branches'), [
            'name' => 'Sucursal propia',
            'address' => 'Av. Central 1',
            'phone' => '5512345678',
            'timezone' => 'America/Cancun',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'branches'));

        $branch = Branch::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('America/Cancun', $branch->timezone);

        $this->put($this->tenantPath($tenant, 'branches/'.$branch->public_id), [
            'name' => 'Sucursal propia',
            'timezone' => '',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'branches'));

        $this->assertNull($branch->fresh()->timezone);
    }

    public function test_branches_create_edit_deactivate_authorization_and_isolation_flow(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $this->actingAsTenant($owner, $tenant);

        $this->get($this->tenantPath($tenant, 'branches'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('App/Branches/Index'));

        $this->post($this->tenantPath($tenant, 'branches'), [
            'name' => 'Matriz',
            'address' => 'Av. Principal 100',
            'phone' => '55 1234 5678',
            'timezone' => 'America/Santo_Domingo',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'branches'));

        $branch = Branch::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('Matriz', $branch->name);
        $this->assertSame('America/Santo_Domingo', $branch->timezone);

        $this->post($this->tenantPath($tenant, 'branches'), ['name' => 'Matriz'])
            ->assertSessionHasErrors('name');

        $this->put($this->tenantPath($tenant, 'branches/'.$branch->public_id), [
            'name' => 'Matriz actualizada',
            'address' => 'Av. Actualizada 200',
        ])->assertRedirect($this->tenantPath($tenant, 'branches'));

        $this->assertSame('Av. Actualizada 200', $branch->fresh()->address);
        $this->assertTrue($branch->fresh()->is_active);

        $this->put($this->tenantPath($tenant, 'branches/'.$branch->public_id), [
            'name' => 'Matriz actualizada',
            'is_active' => false,
        ])->assertRedirect($this->tenantPath($tenant, 'branches'));

        $this->assertFalse($branch->fresh()->is_active);

        $foreign = $this->foreignTenant('Integración ajena sucursales '.$this->token());
        $foreignBranch = Branch::factory()->create(['tenant_id' => $foreign->id, 'name' => 'Solo ajena']);

        $this->actingAsTenant($owner, $tenant);
        $this->get($this->tenantPath($tenant, 'branches/'.$foreignBranch->public_id.'/edit'))->assertNotFound();
        $this->delete($this->tenantPath($tenant, 'branches/'.$foreignBranch->public_id))->assertNotFound();

        $staff = $this->createMember($tenant, 'staff', ['email' => 'staff-branch-'.$this->token().'@example.com']);
        $this->actingAsTenant($staff, $tenant)
            ->post($this->tenantPath($tenant, 'branches'), ['name' => 'No permitida'])
            ->assertForbidden();
    }

    public function test_services_create_edit_toggle_and_barber_assignment_flow(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $this->actingAsTenant($owner, $tenant);

        $this->post($this->tenantPath($tenant, 'services'), [
            'name' => 'Corte integral',
            'description' => 'Corte con acabado.',
            'duration_minutes' => 45,
            'price' => '350.50',
            'tax_included' => true,
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'services'));

        $service = Service::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(35050, $service->price_minor);

        $this->get($this->tenantPath($tenant, 'services'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('App/Services/Index')
                ->where('services.data.0.price', '350.50')
            );

        $this->post($this->tenantPath($tenant, 'services'), [
            'name' => 'Inválido',
            'duration_minutes' => 2,
            'price' => '10.999',
        ])->assertSessionHasErrors(['duration_minutes', 'price']);

        $this->put($this->tenantPath($tenant, 'services/'.$service->public_id), [
            'name' => 'Corte premium',
            'duration_minutes' => 60,
            'price' => '400.00',
            'tax_included' => true,
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'services'));

        $this->assertSame(40000, $service->fresh()->price_minor);

        $this->patch($this->tenantPath($tenant, 'services/'.$service->public_id.'/toggle'))
            ->assertRedirect();
        $this->assertFalse($service->fresh()->is_active);

        $this->assertTrue(AuditLog::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('action', 'service.deactivated')
            ->exists());

        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $assignmentPath = $this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/services');

        $this->get($assignmentPath)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('App/Barbers/Services'));

        $this->put($assignmentPath, ['services' => [$service->public_id]])
            ->assertRedirect($this->tenantPath($tenant, 'barbers/'.$barber->public_id));

        $this->assertSame(1, DB::table('barber_services')->where('barber_id', $barber->id)->where('service_id', $service->id)->count());
        $this->assertTrue(AuditLog::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('action', 'barber.services_updated')
            ->exists());

        $foreign = $this->foreignTenant('Integración ajena servicios '.$this->token());
        $foreignService = Service::factory()->create(['tenant_id' => $foreign->id]);

        $this->actingAsTenant($owner, $tenant);
        $this->put($assignmentPath, ['services' => [$foreignService->public_id]])
            ->assertSessionHasErrors('services');
    }

    public function test_barbers_crud_toggle_audit_and_cross_tenant_flow(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $foreign = $this->foreignTenant('Integración ajena barberos '.$this->token());
        $foreignUser = $this->createMember($foreign, 'staff', ['email' => 'barber-foreign-'.$this->token().'@example.com']);
        $foreignBarber = Barber::factory()->create(['tenant_id' => $foreign->id, 'user_id' => $foreignUser->id]);

        $this->actingAsTenant($owner, $tenant);
        $this->post($this->tenantPath($tenant, 'barbers'), [
            'first_name' => 'Ataque',
            'last_name' => 'Cruzado',
            'user_id' => $foreignUser->id,
            'is_active' => true,
        ])->assertSessionHasErrors('user_id');

        $this->get($this->tenantPath($tenant, 'barbers/'.$foreignBarber->public_id.'/edit'))->assertNotFound();
        $this->put($this->tenantPath($tenant, 'barbers/'.$foreignBarber->public_id), [
            'first_name' => 'Hackeado',
            'last_name' => 'Ajeno',
        ])->assertNotFound();
        $this->delete($this->tenantPath($tenant, 'barbers/'.$foreignBarber->public_id))->assertNotFound();

        $this->post($this->tenantPath($tenant, 'barbers'), [
            'first_name' => 'Ana',
            'last_name' => 'López',
            'email' => 'ana-'.$this->token().'@example.com',
            'phone' => '5512345678',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'barbers'));

        $barber = Barber::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();

        $this->get($this->tenantPath($tenant, 'barbers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('App/Barbers/Index'));
        $this->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('App/Barbers/Show'));

        $this->put($this->tenantPath($tenant, 'barbers/'.$barber->public_id), [
            'first_name' => 'Ana María',
            'last_name' => 'López',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'barbers'));

        $this->patch($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/toggle'))->assertRedirect();
        $this->assertFalse($barber->fresh()->is_active);

        foreach (['barber.created', 'barber.deactivated'] as $action) {
            $this->assertTrue(AuditLog::query()
                ->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('action', $action)
                ->exists());
        }

        $this->delete($this->tenantPath($tenant, 'barbers/'.$barber->public_id))->assertRedirect();
        $this->assertNull(Barber::query()->withoutGlobalScope('tenant')->find($barber->id));
    }

    public function test_commission_rules_management_flow_without_calculations(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $this->actingAsTenant($owner, $tenant);

        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $tenant->id]);

        $this->post($this->tenantPath($tenant, 'commissions'), [
            'target_type' => 'barber',
            'calculation_type' => 'fixed',
            'barber_id' => $barber->public_id,
            'fixed_amount' => '45.50',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'commissions'));

        $rule = CommissionRule::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(4550, $rule->fixed_amount_minor);

        $this->get($this->tenantPath($tenant, 'commissions?type=barber&status=active'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('App/Commissions/Index')
                ->where('filters.type', 'barber')
            );

        $this->put($this->tenantPath($tenant, 'commissions/'.$rule->public_id), [
            'target_type' => 'service',
            'calculation_type' => 'percentage',
            'service_id' => $service->public_id,
            'rate_bps' => 1250,
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'commissions'));

        $this->assertNull($rule->fresh()->barber_id);
        $this->assertSame(1250, $rule->fresh()->rate_bps);

        $this->patch($this->tenantPath($tenant, 'commissions/'.$rule->public_id.'/toggle'))->assertRedirect();
        $this->assertFalse($rule->fresh()->is_active);

        $this->delete($this->tenantPath($tenant, 'commissions/'.$rule->public_id))->assertRedirect();
        $this->assertSame(0, CommissionRule::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count());

        $this->post($this->tenantPath($tenant, 'commissions'), [
            'target_type' => 'barber',
            'calculation_type' => 'percentage',
            'barber_id' => $barber->public_id,
            'rate_bps' => 10001,
            'is_active' => true,
        ])->assertSessionHasErrors('rate_bps');

        $foreign = $this->foreignTenant('Integración ajena comisiones '.$this->token());
        $foreignBarber = Barber::factory()->create(['tenant_id' => $foreign->id]);

        $this->actingAsTenant($owner, $tenant);
        $this->post($this->tenantPath($tenant, 'commissions'), [
            'target_type' => 'barber',
            'calculation_type' => 'percentage',
            'barber_id' => $foreignBarber->public_id,
            'rate_bps' => 1500,
            'is_active' => true,
        ])->assertSessionHasErrors('barber_id');

        $staff = $this->createMember($tenant, 'staff', ['email' => 'staff-commission-'.$this->token().'@example.com']);
        $this->actingAsTenant($staff, $tenant)
            ->get($this->tenantPath($tenant, 'commissions'))
            ->assertForbidden();
    }

    public function test_customers_registration_duplicates_loyalty_card_and_portal_flow(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $this->grantLoyaltyCardManageForTest($tenant);
        $this->actingAsTenant($owner, $tenant);

        $email = 'cliente-'.$this->token().'@example.com';
        $this->post($this->tenantPath($tenant, 'customers'), [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => strtoupper($email),
            'phone' => '55 1234 5678',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'customers'));

        $customer = Customer::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(strtolower($email), $customer->email_normalized);
        $this->assertSame('+525512345678', $customer->phone_e164);

        $this->post($this->tenantPath($tenant, 'customers'), [
            'first_name' => 'Rosa',
            'last_name' => 'Pérez',
            'email' => $email,
            'phone' => '5512345678',
            'is_active' => true,
        ])->assertSessionHas('duplicate_candidates');

        $this->get($this->tenantPath($tenant, 'customers'))->assertOk();

        $cardToken = null;
        $this->get($this->tenantPath($tenant, 'customers/'.$customer->public_id.'/duplicates'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Customers/Duplicates')
                ->where('source.public_id', $customer->public_id)
            );

        $this->post($this->tenantPath($tenant, 'customers/'.$customer->public_id.'/loyalty-card'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$cardToken): Assert {
                $page->component('App/Customers/LoyaltyCard')
                    ->where('token', function ($value) use (&$cardToken): bool {
                        return is_string($value) && str_starts_with($value, 'mbc_') && ($cardToken = $value) !== null;
                    });

                return $page;
            });

        $this->assertNotNull($cardToken);
        $this->assertSame(1, $customer->loyaltyCard()->count());
        $this->assertDatabaseMissing('loyalty_cards', ['token_hash' => $cardToken]);

        $this->patch($this->tenantPath($tenant, 'customers/'.$customer->public_id.'/loyalty-card/rotate'))
            ->assertOk();
        $this->assertSame(1, $customer->loyaltyCard()->count());

        $foreign = $this->foreignTenant('Integración ajena clientes '.$this->token());
        $foreignCustomer = Customer::factory()->create(['tenant_id' => $foreign->id]);

        $this->actingAsTenant($owner, $tenant);
        $this->get($this->tenantPath($tenant, 'customers/'.$foreignCustomer->public_id.'/edit'))->assertNotFound();
        $this->delete($this->tenantPath($tenant, 'customers/'.$foreignCustomer->public_id))->assertNotFound();
    }

    public function test_loyalty_programs_crud_toggle_isolation_and_audit_flow(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $this->actingAsTenant($owner, $tenant);

        $this->post($this->tenantPath($tenant, 'loyalty-programs'), [
            'name' => 'Visitas',
            'code' => 'visitas',
            'description' => 'Programa base',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'));

        $program = LoyaltyProgram::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('VISITAS', $program->code);

        $this->get($this->tenantPath($tenant, 'loyalty-programs?q=Visitas&status=active&per_page=15'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('App/LoyaltyPrograms/Index')
                ->where('filters.q', 'Visitas')
            );

        $this->get($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('App/LoyaltyPrograms/Show')
                ->where('program.ledger_entries_count', 0)
            );

        $this->put($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id), [
            'name' => 'Visitas premium',
            'code' => 'visitas',
            'description' => 'Programa actualizado',
            'is_active' => true,
        ])->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'));

        $this->patch($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id.'/toggle'))
            ->assertRedirect();
        $this->assertFalse($program->fresh()->is_active);

        foreach (['loyalty_program.created', 'loyalty_program.updated', 'loyalty_program.deactivated'] as $action) {
            $this->assertTrue(AuditLog::query()
                ->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('action', $action)
                ->exists());
        }

        $this->post($this->tenantPath($tenant, 'loyalty-programs'), [
            'name' => 'Duplicado',
            'code' => 'visitas',
            'is_active' => true,
        ])->assertSessionHasErrors('code');

        $foreign = $this->foreignTenant('Integración ajena lealtad '.$this->token());
        $foreignProgram = LoyaltyProgram::query()->withoutGlobalScope('tenant')->create([
            'tenant_id' => $foreign->id,
            'name' => 'Ajeno',
            'code' => 'AJENO',
            'is_active' => true,
        ]);

        $this->actingAsTenant($owner, $tenant);
        $this->get($this->tenantPath($tenant, 'loyalty-programs/'.$foreignProgram->public_id))->assertNotFound();

        $staff = $this->createMember($tenant, 'staff', ['email' => 'staff-loyalty-'.$this->token().'@example.com']);
        $this->actingAsTenant($staff, $tenant)
            ->post($this->tenantPath($tenant, 'loyalty-programs'), [
                'name' => 'No permitido',
                'code' => 'NO',
                'is_active' => true,
            ])->assertForbidden();

        $this->actingAsTenant($owner, $tenant)
            ->delete($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id))
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'));
    }

    private function foreignTenant(string $label): Tenant
    {
        app(TenantContext::class)->clear();

        return $this->createTenant($label);
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Integración operación '.$this->token());
        $owner = $this->createMember($tenant, 'owner', ['email' => 'owner-op-'.$this->token().'@example.com']);

        return [$tenant, $owner];
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
