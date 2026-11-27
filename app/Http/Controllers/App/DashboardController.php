<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\TenantMembership;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class DashboardController extends Controller
{
    public function __invoke(TenantContext $context): Response
    {
        abort_unless($context->hasPermission('tenant.view'), 403);

        $tenantId = $context->tenantId();

        $customersCount = Customer::query()->count();
        $servicesCount = Service::query()->count();
        $branchesCount = Branch::query()->count();
        $activeMembersCount = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->count();

        $staffMembersCount = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query
                ->withoutGlobalScope('tenant')
                ->where('slug', 'staff'))
            ->count();

        $activeBarbersCount = $staffMembersCount;
        $barbersModuleReady = false;
        try {
            if (Schema::hasTable('barbers')) {
                $barbersModuleReady = true;
                $activeBarbersCount = Barber::query()->where('is_active', true)->count();
            }
        } catch (Throwable $exception) {
            report($exception);
            $barbersModuleReady = false;
            $activeBarbersCount = $staffMembersCount;
        }

        $recentActivity = [];
        $recentActivityAvailable = true;
        $canViewAudit = $context->hasPermission('audit.view');
        if ($canViewAudit) {
            try {
                if (Schema::hasTable('audit_logs')) {
                    $recentActivity = AuditLog::query()
                        ->where('tenant_id', $tenantId)
                        ->latest('created_at')
                        ->limit(8)
                        ->get(['action', 'module', 'result', 'created_at', 'context'])
                        ->map(fn (AuditLog $log): array => [
                            'action' => $log->action,
                            'module' => $log->module,
                            'result' => $log->result,
                            'summary' => $this->summarize($log),
                            'created_at' => $log->created_at?->format('Y-m-d H:i'),
                        ])
                        ->all();
                } else {
                    $recentActivityAvailable = false;
                }
            } catch (Throwable $exception) {
                report($exception);
                $recentActivityAvailable = false;
                $recentActivity = [];
            }
        }

        $barbersAction = null;
        if ($context->hasPermission('barbers.view')) {
            $barbersAction = $activeBarbersCount === 0 && $context->hasPermission('barbers.create')
                ? ['label' => 'Crear barbero', 'href' => $this->tenantRoute('app.barbers.create')]
                : ['label' => 'Ver barberos', 'href' => $this->tenantRoute('app.barbers.index')];
        } elseif ($context->hasPermission('team.view') || $context->hasPermission('tenant.view')) {
            $barbersAction = ['label' => 'Revisar configuración', 'href' => $this->tenantRoute('app.settings.edit')];
        }

        $cards = [
            [
                'key' => 'sales',
                'label' => 'Resumen de ventas',
                'status' => 'pending_module',
                'value' => null,
                'description' => 'El módulo de ventas aún no está disponible en esta etapa.',
                'empty_title' => 'Sin ventas registradas',
                'empty_description' => 'Cuando el módulo de ventas esté activo, aquí verás el resumen del periodo.',
                'action' => null,
            ],
            [
                'key' => 'appointments_today',
                'label' => 'Citas del día',
                'status' => 'pending_module',
                'value' => null,
                'description' => 'El módulo de agenda y citas aún no está disponible.',
                'empty_title' => 'Sin citas para hoy',
                'empty_description' => 'Registra servicios y configura tu operación para comenzar a agendar citas cuando el módulo esté disponible.',
                'action' => $context->hasPermission('services.view') && $servicesCount === 0
                    ? ['label' => 'Crear primer servicio', 'href' => $this->tenantRoute('app.services.create')]
                    : ($context->hasPermission('services.view')
                        ? ['label' => 'Ver servicios', 'href' => $this->tenantRoute('app.services.index')]
                        : null),
            ],
            [
                'key' => 'customers',
                'label' => 'Clientes',
                'status' => $customersCount > 0 ? 'ready' : 'empty',
                'value' => $customersCount,
                'description' => $customersCount > 0 ? 'Clientes registrados en este espacio.' : 'Aún no hay clientes registrados.',
                'empty_title' => 'Sin clientes',
                'empty_description' => 'Agrega tus primeros clientes para comenzar a construir el historial del negocio.',
                'action' => $context->hasPermission('customers.create')
                    ? ['label' => 'Agregar cliente', 'href' => $this->tenantRoute('app.customers.create')]
                    : ($context->hasPermission('customers.view')
                        ? ['label' => 'Ver clientes', 'href' => $this->tenantRoute('app.customers.index')]
                        : null),
            ],
            [
                'key' => 'active_barbers',
                'label' => 'Barberos activos',
                'status' => $activeBarbersCount > 0 ? 'ready' : 'empty',
                'value' => $activeBarbersCount,
                'description' => $activeBarbersCount > 0
                    ? ($barbersModuleReady
                        ? 'Perfiles de barbero activos registrados en este espacio.'
                        : 'Miembros con rol de personal activo en este espacio (estimación mientras se habilita el módulo de barberos).')
                    : ($barbersModuleReady
                        ? 'No hay barberos activos registrados.'
                        : 'No hay barberos o personal activo registrado.'),
                'empty_title' => 'Sin barberos registrados',
                'empty_description' => $barbersModuleReady
                    ? 'Registra barberos para asignar atención y servicios cuando los módulos operativos lo requieran.'
                    : 'Registra barberos cuando el módulo esté disponible, o gestiona miembros del equipo desde la configuración.',
                'action' => $barbersAction,
            ],
            [
                'key' => 'services',
                'label' => 'Servicios',
                'status' => $servicesCount > 0 ? 'ready' : 'empty',
                'value' => $servicesCount,
                'description' => $servicesCount > 0 ? 'Servicios disponibles en el catálogo.' : 'Aún no hay servicios configurados.',
                'empty_title' => 'Sin servicios',
                'empty_description' => 'Crea tu catálogo de servicios con duración y precio para operar con claridad.',
                'action' => $context->hasPermission('services.create')
                    ? ['label' => 'Crear servicio', 'href' => $this->tenantRoute('app.services.create')]
                    : ($context->hasPermission('services.view')
                        ? ['label' => 'Ver servicios', 'href' => $this->tenantRoute('app.services.index')]
                        : null),
            ],
        ];

        return Inertia::render('App/Dashboard', [
            'cards' => $cards,
            'highlights' => [
                'branches' => $branchesCount,
                'active_members' => $activeMembersCount,
            ],
            'recent_activity' => $recentActivity,
            'recent_activity_status' => ! $recentActivityAvailable ? 'unavailable' : ($recentActivity === [] ? 'empty' : 'ready'),
            'can_view_audit' => $canViewAudit,
        ]);
    }

    private function summarize(AuditLog $log): string
    {
        $name = data_get($log->context, 'name');
        $suffix = is_string($name) && $name !== '' ? ': '.$name : '';

        return match ($log->action) {
            'tenant.settings.updated' => 'Configuración del espacio actualizada'.$suffix,
            'branch.created' => 'Sucursal creada'.$suffix,
            'branch.updated' => 'Sucursal actualizada'.$suffix,
            'branch.deleted' => 'Sucursal eliminada'.$suffix,
            'customer.created' => 'Cliente creado'.$suffix,
            'customer.updated' => 'Cliente actualizado'.$suffix,
            'customer.deleted' => 'Cliente eliminado'.$suffix,
            'service.created' => 'Servicio creado'.$suffix,
            'service.updated' => 'Servicio actualizado'.$suffix,
            'service.deleted' => 'Servicio eliminado'.$suffix,
            'barber.created' => 'Barbero creado'.$suffix,
            'barber.updated' => 'Barbero actualizado'.$suffix,
            'barber.deleted' => 'Barbero eliminado'.$suffix,
            'barber.activated' => 'Barbero activado'.$suffix,
            'barber.deactivated' => 'Barbero desactivado'.$suffix,
            'auth.login.succeeded' => 'Inicio de sesión exitoso',
            'auth.login.failed' => 'Intento de inicio de sesión fallido',
            'auth.login.blocked' => 'Inicio de sesión bloqueado',
            'auth.password_reset_requested' => 'Solicitud de restablecimiento de contraseña',
            'auth.password_reset' => 'Contraseña restablecida',
            'auth.logout' => 'Cierre de sesión',
            default => 'Actividad registrada en '.$log->module,
        };
    }
}
