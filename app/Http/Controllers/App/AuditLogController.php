<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\AuditLogIndexRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AuditLogController extends Controller
{
    public function index(AuditLogIndexRequest $request): Response
    {
        $this->authorize('viewAny', AuditLog::class);

        $tenantId = $request->tenantId();
        $filters = $request->filters();

        $emptyLogs = [
            'data' => [],
            'current_page' => 1,
            'from' => null,
            'last_page' => 1,
            'per_page' => 15,
            'to' => null,
            'total' => 0,
        ];

        $available = false;
        try {
            $available = Schema::hasTable('audit_logs');
        } catch (Throwable $exception) {
            report($exception);
            $available = false;
        }

        if (! $available) {
            return Inertia::render('App/Audit/Index', [
                'logs' => $emptyLogs,
                'filters' => $filters,
                'options' => [
                    'modules' => [],
                    'actions' => [],
                    'results' => ['success', 'failure', 'blocked', 'requested'],
                    'users' => [],
                ],
                'available' => false,
            ]);
        }

        try {
            $logs = AuditLog::query()
                ->with('user:id,name,email')
                ->where('tenant_id', $tenantId)
                ->when($filters['module'], fn ($q, $module) => $q->where('module', $module))
                ->when($filters['action'], fn ($q, $action) => $q->where('action', $action))
                ->when($filters['result'], fn ($q, $result) => $q->where('result', $result))
                ->when($filters['user_id'], fn ($q, $userId) => $q->where('user_id', $userId))
                ->when($filters['date_from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                ->when($filters['date_to'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();

            $logs->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'module' => $log->module,
                'result' => $log->result,
                'summary' => $this->summary($log),
                'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'name' => $log->user->name,
                    'email' => $log->user->email,
                ] : null,
                'auditable_type' => $log->auditable_type ? class_basename($log->auditable_type) : null,
                'auditable_id' => $log->auditable_id,
            ]);

            $modules = AuditLog::query()
                ->where('tenant_id', $tenantId)
                ->select('module')
                ->distinct()
                ->orderBy('module')
                ->pluck('module')
                ->values();

            $actions = AuditLog::query()
                ->where('tenant_id', $tenantId)
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action')
                ->values();

            $users = User::query()
                ->whereIn('id', AuditLog::query()->where('tenant_id', $tenantId)->whereNotNull('user_id')->select('user_id'))
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])
                ->values();

            return Inertia::render('App/Audit/Index', [
                'logs' => $logs,
                'filters' => $filters,
                'options' => [
                    'modules' => $modules,
                    'actions' => $actions,
                    'results' => ['success', 'failure', 'blocked', 'requested'],
                    'users' => $users,
                ],
                'available' => true,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return Inertia::render('App/Audit/Index', [
                'logs' => $emptyLogs,
                'filters' => $filters,
                'options' => [
                    'modules' => [],
                    'actions' => [],
                    'results' => ['success', 'failure', 'blocked', 'requested'],
                    'users' => [],
                ],
                'available' => false,
            ]);
        }
    }

    private function summary(AuditLog $log): string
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
