<?php

namespace App\Support\Platform;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PlatformAuditDirectory
{
    private const TENANT_SETTINGS_UPDATED = 'tenant.settings.updated';

    private const AUDIT_TIMEZONE = 'America/Mexico_City';

    public const ACTION_LABELS = [
        PlatformAuditLogger::LOGIN_SUCCESS => 'Ingreso correcto',
        PlatformAuditLogger::LOGIN_FAILURE => 'Ingreso fallido',
        PlatformAuditLogger::LOGIN_THROTTLED => 'Ingreso limitado',
        PlatformAuditLogger::LOGOUT => 'Cierre de sesión',
        PlatformAuditLogger::ACCESS_DENIED => 'Acceso denegado',
        PlatformAuditLogger::CONTEXT_VIOLATION => 'Violación de contexto',
        PlatformAuditLogger::ADMIN_CREATED => 'Administrador creado',
        PlatformAuditLogger::ADMIN_STATUS_CHANGED => 'Estado de administrador cambiado',
        PlatformAuditLogger::ADMIN_ROLE_CHANGED => 'Rol de administrador cambiado',
        PlatformAuditLogger::ADMIN_PERMISSIONS_CHANGED => 'Permisos de administrador cambiados',
        PlatformAuditLogger::ORGANIZATION_CREATED => 'Organización creada',
        self::TENANT_SETTINGS_UPDATED => 'Configuración de organización actualizada',
        PlatformAuditLogger::PLAN_CREATED => 'Plan creado',
        PlatformAuditLogger::PLAN_UPDATED => 'Plan actualizado',
        PlatformAuditLogger::PLAN_VERSION_CREATED => 'Versión de plan creada',
        PlatformAuditLogger::PLAN_VERSION_PUBLISHED => 'Versión de plan publicada',
        PlatformAuditLogger::PLAN_DISCONTINUED => 'Plan descontinuado',
        PlatformAuditLogger::PLAN_VERSION_DISCONTINUED => 'Versión de plan descontinuada',
    ];

    public const MODULE_LABELS = [
        'platform.auth' => 'Acceso',
        'platform.access' => 'Permisos',
        'platform.context' => 'Contexto',
        'platform.admins' => 'Administradores',
        'platform.organizations' => 'Organizaciones',
        'tenant' => 'Configuración de organización',
        'platform.plans' => 'Catálogo de planes',
        'platform.plans.versions' => 'Versiones de planes',
    ];

    public const RESULT_LABELS = [
        'success' => 'Correcto',
        'failure' => 'Fallido',
        'denied' => 'Denegado',
    ];

    public const ENTITY_TYPE_LABELS = [
        'tenant' => 'Organización',
        'platform_admin' => 'Administrador de plataforma',
        'plan' => 'Plan',
        'plan_version' => 'Versión de plan',
    ];

    public const ACTOR_LABELS = [
        'all' => 'Todos los actores',
        'me' => 'Mis eventos',
    ];

    public const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 50;

    private const MAX_DATE_RANGE_DAYS = 365;

    private const DETAIL_LABELS = [
        'role' => 'Rol',
        'permissions' => 'Permisos',
        'status' => 'Estado',
        'tenant' => 'Organización',
        'public_id' => 'Identificador público',
        'slug' => 'Identificador',
        'name' => 'Nombre',
        'notes' => 'Motivo',
        'version_public_ids' => 'Versiones afectadas',
        'plan_public_id' => 'Plan afectado',
        'scope' => 'Alcance',
        'currency_code' => 'Moneda',
        'billing_period_label' => 'Periodicidad',
        'changed_fields' => 'Campos modificados',
        'timezone' => 'Zona horaria',
        'previous' => 'Valor anterior',
        'current' => 'Valor nuevo',
    ];

    private const DETAIL_SOURCES = [
        'context' => 'Contexto',
        'before' => 'Estado anterior',
        'after' => 'Estado posterior',
    ];

    public function __construct(private readonly PlatformContext $context) {}

    public function filters(Request $request): array
    {
        $dateFrom = $this->date($this->stringQuery($request, 'date_from', ''));
        $dateTo = $this->date($this->stringQuery($request, 'date_to', ''));

        if ($dateFrom === null || $dateTo === null) {
            $dateFrom = null;
            $dateTo = null;
        } else {
            $from = Carbon::createFromFormat('!Y-m-d', $dateFrom);
            $to = Carbon::createFromFormat('!Y-m-d', $dateTo);

            if ($from === false || $to === false || $from->gt($to) || $from->diffInDays($to) > self::MAX_DATE_RANGE_DAYS) {
                $dateFrom = null;
                $dateTo = null;
            }
        }

        $organization = strtoupper(trim($this->stringQuery($request, 'organization', '')));
        if (preg_match('/^[A-Z0-9]{26}$/', $organization) !== 1) {
            $organization = '';
        }

        $perPage = $request->query('per_page', self::DEFAULT_PER_PAGE);
        $perPage = is_numeric($perPage) ? (int) $perPage : self::DEFAULT_PER_PAGE;
        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        return [
            'action' => $this->choice($request, 'action', array_keys(self::ACTION_LABELS)),
            'module' => $this->choice($request, 'module', array_keys(self::MODULE_LABELS)),
            'result' => $this->choice($request, 'result', array_keys(self::RESULT_LABELS)),
            'actor' => $this->choice($request, 'actor', array_keys(self::ACTOR_LABELS)),
            'entity_type' => $this->choice($request, 'entity_type', array_keys(self::ENTITY_TYPE_LABELS)),
            'organization' => $organization,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'per_page' => $perPage,
        ];
    }

    public function options(): array
    {
        return [
            'actions' => $this->optionsFromLabels(self::ACTION_LABELS),
            'modules' => $this->optionsFromLabels(self::MODULE_LABELS),
            'results' => $this->optionsFromLabels(self::RESULT_LABELS),
            'actors' => $this->optionsFromLabels(self::ACTOR_LABELS),
            'resources' => $this->optionsFromLabels(self::ENTITY_TYPE_LABELS),
            'per_page' => self::PER_PAGE_OPTIONS,
        ];
    }

    public function paginate(Request $request, ?array $filters = null): LengthAwarePaginator
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::AUDIT_VIEW), 403);

        $filters ??= $this->filters($request);

        $query = DB::query()->fromSub(
            $this->platformEventsQuery()->unionAll($this->tenantSettingsEventsQuery()),
            'audit_events',
        );

        if ($filters['action'] !== 'all') {
            $query->where('audit_events.action', $filters['action']);
        }

        if ($filters['module'] !== 'all') {
            $query->where('audit_events.module', $filters['module']);
        }

        if ($filters['result'] !== 'all') {
            $query->where('audit_events.result', $filters['result']);
        }

        if ($filters['entity_type'] !== 'all') {
            $query->where('audit_events.entity_type', $filters['entity_type']);
        }

        if ($filters['actor'] === 'me') {
            $query->where(function (Builder $query): void {
                $query->where('audit_events.actor_user_id', $this->context->userId)
                    ->orWhere('audit_events.actor_platform_admin_id', $this->context->platformAdminId);
            });
        }

        if ($filters['organization'] !== '') {
            $query->where('audit_events.organization_public_id', $filters['organization']);
        }

        if ($filters['date_from'] !== null) {
            $from = Carbon::createFromFormat('!Y-m-d', $filters['date_from'], self::AUDIT_TIMEZONE);

            if ($from !== false) {
                $query->where('audit_events.created_at', '>=', $from->startOfDay()->utc()->toDateTimeString());
            }
        }

        if ($filters['date_to'] !== null) {
            $to = Carbon::createFromFormat('!Y-m-d', $filters['date_to'], self::AUDIT_TIMEZONE);

            if ($to !== false) {
                $query->where('audit_events.created_at', '<=', $to->endOfDay()->utc()->toDateTimeString());
            }
        }

        $events = $query
            ->orderByDesc('audit_events.created_at')
            ->orderByDesc('audit_events.log_id')
            ->paginate($filters['per_page'])
            ->withQueryString();

        $events->getCollection()->transform(function (object $log): array {
            $context = self::decodeArray($log->context ?? null);
            $before = self::decodeArray($log->before ?? null);
            $after = self::decodeArray($log->after ?? null);

            if ($log->source === 'tenant') {
                $context = $context ?? [];
                $timezone = is_array($context['timezone'] ?? null) ? $context['timezone'] : [];
                $tenantContext = is_array($context['tenant'] ?? null) ? $context['tenant'] : [];
                $before = [
                    'timezone' => $timezone['previous'] ?? null,
                ];
                $after = [
                    'timezone' => $timezone['current'] ?? null,
                ];
                $context = [
                    'changed_fields' => $context['changed_fields'] ?? [],
                    'tenant' => [
                        'name' => $tenantContext['name'] ?? $context['name'] ?? null,
                        'slug' => $tenantContext['slug'] ?? $context['slug'] ?? null,
                    ],
                ];
            }

            return [
                'created_at' => $log->created_at === null
                    ? null
                    : Carbon::parse($log->created_at)->toIso8601String(),
                'action' => (string) $log->action,
                'action_label' => self::ACTION_LABELS[$log->action] ?? (string) $log->action,
                'module' => $log->module === null ? null : (string) $log->module,
                'module_label' => $log->module === null
                    ? null
                    : (self::MODULE_LABELS[$log->module] ?? (string) $log->module),
                'result' => (string) $log->result,
                'result_label' => self::RESULT_LABELS[$log->result] ?? 'Sin clasificar',
                'actor' => [
                    'name' => $log->actor_name === null && $log->admin_name === null
                        ? null
                        : (string) ($log->actor_name ?? $log->admin_name),
                    'role' => $log->actor_role === null ? null : (string) $log->actor_role,
                ],
                'entity_type' => $log->entity_type === null ? null : (string) $log->entity_type,
                'entity_type_label' => $log->entity_type === null
                    ? null
                    : (self::ENTITY_TYPE_LABELS[$log->entity_type] ?? 'Recurso'),
                'entity_id' => $log->entity_id === null ? null : (string) $log->entity_id,
                'details' => self::safeDetails($context, $before, $after),
            ];
        });

        return $events;
    }

    private function platformEventsQuery(): Builder
    {
        return DB::table('platform_audit_logs as p')
            ->leftJoin('users as actor_user', 'actor_user.id', '=', 'p.actor_user_id')
            ->leftJoin('platform_admins as actor_admin', 'actor_admin.id', '=', 'p.actor_platform_admin_id')
            ->leftJoin('users as admin_user', 'admin_user.id', '=', 'actor_admin.user_id')
            ->select([
                DB::raw("'platform' as source"),
                'p.id as log_id',
                'p.created_at',
                'p.action',
                'p.module',
                'p.result',
                'p.actor_role',
                'p.actor_user_id',
                'p.actor_platform_admin_id',
                DB::raw("CASE WHEN p.entity_type = 'tenant' THEN p.entity_id END as organization_public_id"),
                'p.entity_type',
                'p.entity_id',
                'p.context',
                'p.before',
                'p.after',
                'actor_user.name as actor_name',
                'admin_user.name as admin_name',
            ]);
    }

    private function tenantSettingsEventsQuery(): Builder
    {
        return DB::table('audit_logs as a')
            ->join('tenants as tenant', 'tenant.id', '=', 'a.tenant_id')
            ->leftJoin('users as tenant_user', 'tenant_user.id', '=', 'a.user_id')
            ->where('a.action', self::TENANT_SETTINGS_UPDATED)
            ->select([
                DB::raw("'tenant' as source"),
                'a.id as log_id',
                'a.created_at',
                'a.action',
                DB::raw("'tenant' as module"),
                'a.result',
                DB::raw("'Miembro del espacio' as actor_role"),
                'a.user_id as actor_user_id',
                DB::raw('NULL as actor_platform_admin_id'),
                'tenant.public_id as organization_public_id',
                DB::raw("'tenant' as entity_type"),
                'tenant.public_id as entity_id',
                'a.context',
                DB::raw('NULL as `before`'),
                DB::raw('NULL as `after`'),
                'tenant_user.name as actor_name',
                DB::raw('NULL as admin_name'),
            ]);
    }

    /** @return array<string, mixed>|null */
    private static function decodeArray(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    public static function safeDetails(?array $context, ?array $before, ?array $after): array
    {
        $details = [];

        foreach (['context' => $context, 'before' => $before, 'after' => $after] as $source => $data) {
            if ($data === null || count($details) >= 8) {
                continue;
            }

            self::collectDetails($data, self::DETAIL_SOURCES[$source], $details);
        }

        return array_slice($details, 0, 8);
    }

    private static function collectDetails(array $data, string $source, array &$details, int $depth = 0): void
    {
        if ($depth > 2 || count($details) >= 8) {
            return;
        }

        foreach ($data as $key => $value) {
            $stringKey = (string) $key;

            if (! array_key_exists($stringKey, self::DETAIL_LABELS) || count($details) >= 8) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if (is_scalar($item)) {
                        $details[] = [
                            'label' => self::DETAIL_LABELS[$stringKey],
                            'value' => (string) $item,
                            'source' => $source,
                        ];

                        continue;
                    }

                    if (is_array($item)) {
                        self::collectDetails($item, $source, $details, $depth + 1);
                    }

                    if (count($details) >= 8) {
                        break;
                    }
                }

                continue;
            }

            if (is_scalar($value)) {
                $details[] = [
                    'label' => self::DETAIL_LABELS[$stringKey],
                    'value' => (string) $value,
                    'source' => $source,
                ];
            }
        }
    }

    private function choice(Request $request, string $key, array $allowed): string
    {
        $value = $this->stringQuery($request, $key, 'all');

        return in_array($value, $allowed, true) ? $value : 'all';
    }

    private function date(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function stringQuery(Request $request, string $key, string $default): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? $value : $default;
    }

    private function optionsFromLabels(array $labels): array
    {
        $options = [];

        foreach ($labels as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => (string) $label];
        }

        return $options;
    }
}
