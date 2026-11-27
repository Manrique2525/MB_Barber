<?php

namespace App\Support\Platform;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\PlanVersion;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

final class PlatformDashboardMetrics
{
    private const TIME_ZONE = 'America/Mexico_City';

    private const RECENT_LIMIT = 5;

    private const CATALOG_ACTIONS = [
        PlatformAuditLogger::PLAN_CREATED,
        PlatformAuditLogger::PLAN_VERSION_CREATED,
        PlatformAuditLogger::PLAN_VERSION_PUBLISHED,
        PlatformAuditLogger::PLAN_DISCONTINUED,
        PlatformAuditLogger::PLAN_VERSION_DISCONTINUED,
    ];

    public function __construct(private readonly PlatformContext $context) {}

    public function summary(): array
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::DASHBOARD_VIEW), 403);

        return [
            'time_zone' => self::TIME_ZONE,
            'generated_at' => now()->toIso8601String(),
            'metrics' => $this->metrics(),
            'catalog' => $this->context->hasPermission(PlatformPermissionCatalog::PLANS_VIEW)
                ? $this->catalogSummary()
                : null,
            'recent_events' => $this->recentEvents(),
            'recent_organizations' => $this->recentOrganizations(),
        ];
    }

    private function metrics(): array
    {
        $organizations = $this->organizationCounts();
        $branches = $this->scalarCount(Branch::query()->withoutGlobalScope('tenant'), 'branches.id');
        $admins = $this->scalarCount(PlatformAdmin::query(), 'platform_admins.id');
        $events = $this->scalarCount(PlatformAuditLog::query(), 'platform_audit_logs.id');

        return [
            [
                'key' => 'organizations_total',
                'label' => 'Organizaciones',
                'value' => $organizations['total'],
                'description' => 'Total de registros en la tabla tenants.',
            ],
            [
                'key' => 'organizations_active',
                'label' => 'Organizaciones activas',
                'value' => $organizations['active'],
                'description' => 'Registros de tenants con is_active en verdadero.',
            ],
            [
                'key' => 'organizations_inactive',
                'label' => 'Organizaciones inactivas',
                'value' => $organizations['inactive'],
                'description' => 'Registros de tenants con is_active en falso.',
            ],
            [
                'key' => 'branches_total',
                'label' => 'Sucursales',
                'value' => $branches,
                'description' => 'Total de registros en la tabla branches, sin importar su estado.',
            ],
            [
                'key' => 'platform_admins_total',
                'label' => 'Administradores de plataforma',
                'value' => $admins,
                'description' => 'Total de registros en platform_admins, sin importar su estado.',
            ],
            [
                'key' => 'audit_events_total',
                'label' => 'Eventos de auditoría',
                'value' => $events,
                'description' => 'Total de registros en platform_audit_logs.',
            ],
        ];
    }

    private function catalogSummary(): array
    {
        $currentPublished = $this->currentPublishedVersions();

        return [
            'metrics' => $this->catalogMetrics($currentPublished),
            'billing_periods' => $this->billingPeriodDistribution(),
            'pricing' => $this->pricingDistribution($currentPublished),
            'recent_events' => $this->recentPlanEvents(),
        ];
    }

    private function catalogMetrics(array $currentPublished): array
    {
        $plans = $this->planCounts($currentPublished);
        $versions = $this->versionCounts();

        return [
            [
                'key' => 'plans_total',
                'label' => 'Planes registrados',
                'value' => $plans['total'],
                'description' => 'Total de planes en el catálogo de la plataforma.',
            ],
            [
                'key' => 'plans_available',
                'label' => 'Planes disponibles',
                'value' => $plans['available'],
                'description' => 'Planes activos con al menos una versión publicada vigente.',
            ],
            [
                'key' => 'plans_discontinued',
                'label' => 'Planes descontinuados',
                'value' => $plans['discontinued'],
                'description' => 'Planes cuyo estado registrado es descontinuado.',
            ],
            [
                'key' => 'plan_versions_published',
                'label' => 'Versiones publicadas',
                'value' => $versions['published'],
                'description' => 'Versiones con estado publicado; el historial se conserva.',
            ],
            [
                'key' => 'plan_versions_discontinued',
                'label' => 'Versiones descontinuadas',
                'value' => $versions['discontinued'],
                'description' => 'Versiones con estado descontinuado; no están disponibles para nuevas operaciones.',
            ],
        ];
    }

    private function planCounts(array $currentPublished): array
    {
        $query = Plan::query()
            ->selectRaw('COUNT(plans.id) as total')
            ->selectRaw("COALESCE(SUM(CASE WHEN plans.status = 'discontinued' THEN 1 ELSE 0 END), 0) as discontinued");

        $planIds = array_map('intval', array_keys($currentPublished));

        if ($planIds === []) {
            $query->selectRaw('0 as available');
        } else {
            $placeholders = implode(',', array_fill(0, count($planIds), '?'));
            $query->selectRaw(
                "COALESCE(SUM(CASE WHEN plans.status = 'active' AND plans.id IN ({$placeholders}) THEN 1 ELSE 0 END), 0) as available",
                $planIds,
            );
        }

        $counts = $query->first();

        return [
            'total' => (int) ($counts->total ?? 0),
            'available' => (int) ($counts->available ?? 0),
            'discontinued' => (int) ($counts->discontinued ?? 0),
        ];
    }

    private function currentPublishedVersions(): array
    {
        $versions = PlanVersion::query()
            ->select([
                'plan_versions.plan_id',
                'plan_versions.public_id',
                'plan_versions.version',
                'plan_versions.published_at',
                'plan_versions.monthly_price_minor',
                'plan_versions.annual_price_minor',
                'plan_versions.currency_code',
                'plan_versions.billing_period',
            ])
            ->where('plan_versions.status', 'published')
            ->orderBy('plan_versions.plan_id')
            ->orderByDesc('plan_versions.version')
            ->orderByDesc('plan_versions.published_at')
            ->orderByDesc('plan_versions.public_id')
            ->get();

        $current = [];

        foreach ($versions as $version) {
            $planId = (int) $version->plan_id;

            if (! array_key_exists($planId, $current)) {
                $current[$planId] = $version;
            }
        }

        return $current;
    }

    private function versionCounts(): array
    {
        $counts = PlanVersion::query()
            ->selectRaw("COALESCE(SUM(CASE WHEN plan_versions.status = 'published' THEN 1 ELSE 0 END), 0) as published")
            ->selectRaw("COALESCE(SUM(CASE WHEN plan_versions.status = 'discontinued' THEN 1 ELSE 0 END), 0) as discontinued")
            ->first();

        return [
            'published' => (int) ($counts->published ?? 0),
            'discontinued' => (int) ($counts->discontinued ?? 0),
        ];
    }

    private function billingPeriodDistribution(): array
    {
        $counts = PlanVersion::query()
            ->selectRaw('plan_versions.billing_period as billing_period')
            ->selectRaw('COUNT(plan_versions.id) as total')
            ->where('plan_versions.status', 'published')
            ->groupBy('plan_versions.billing_period')
            ->get()
            ->mapWithKeys(fn (PlanVersion $version): array => [
                (string) $version->billing_period => (int) $version->total,
            ]);

        return [
            [
                'key' => PlanVersionCommercial::PERIOD_MONTHLY,
                'label' => 'Mensual',
                'value' => (int) ($counts[PlanVersionCommercial::PERIOD_MONTHLY] ?? 0),
            ],
            [
                'key' => PlanVersionCommercial::PERIOD_ANNUAL,
                'label' => 'Anual',
                'value' => (int) ($counts[PlanVersionCommercial::PERIOD_ANNUAL] ?? 0),
            ],
            [
                'key' => 'unknown',
                'label' => 'Sin periodicidad válida',
                'value' => (int) $counts
                    ->except([
                        PlanVersionCommercial::PERIOD_MONTHLY,
                        PlanVersionCommercial::PERIOD_ANNUAL,
                    ])
                    ->sum(),
            ],
        ];
    }

    private function pricingDistribution(array $currentPublished): array
    {
        $free = 0;
        $paid = 0;
        $withoutValidPrices = 0;

        foreach ($currentPublished as $version) {
            if (! $this->hasValidPrices($version)) {
                $withoutValidPrices++;

                continue;
            }

            if ((int) $version->monthly_price_minor === 0 && (int) $version->annual_price_minor === 0) {
                $free++;

                continue;
            }

            $paid++;
        }

        return [
            'free' => $free,
            'paid' => $paid,
            'without_valid_prices' => $withoutValidPrices,
        ];
    }

    private function hasValidPrices(PlanVersion $version): bool
    {
        return $version->currency_code === PlanVersionCommercial::CURRENCY_MXN
            && in_array((string) $version->billing_period, [
                PlanVersionCommercial::PERIOD_MONTHLY,
                PlanVersionCommercial::PERIOD_ANNUAL,
            ], true)
            && $version->monthly_price_minor !== null
            && $version->annual_price_minor !== null;
    }

    private function organizationCounts(): array
    {
        $counts = Tenant::query()
            ->selectRaw('COUNT(tenants.id) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN tenants.is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->selectRaw('COALESCE(SUM(CASE WHEN tenants.is_active = 0 THEN 1 ELSE 0 END), 0) as inactive')
            ->first();

        return [
            'total' => (int) ($counts->total ?? 0),
            'active' => (int) ($counts->active ?? 0),
            'inactive' => (int) ($counts->inactive ?? 0),
        ];
    }

    private function scalarCount(Builder $query, string $column): int
    {
        $result = $query->selectRaw('COUNT('.$column.') as total')->first();

        return (int) ($result->total ?? 0);
    }

    private function recentEvents(): array
    {
        return $this->recentAuditEvents();
    }

    private function recentPlanEvents(): array
    {
        return $this->recentAuditEvents(self::CATALOG_ACTIONS);
    }

    private function recentAuditEvents(?array $actions = null): array
    {
        $query = PlatformAuditLog::query()
            ->select([
                'platform_audit_logs.created_at',
                'platform_audit_logs.action',
                'platform_audit_logs.result',
                'platform_audit_logs.actor_role',
                'platform_audit_logs.entity_type',
            ])
            ->leftJoin('users as actor_user', 'actor_user.id', '=', 'platform_audit_logs.actor_user_id')
            ->leftJoin('platform_admins as actor_admin', 'actor_admin.id', '=', 'platform_audit_logs.actor_platform_admin_id')
            ->leftJoin('users as admin_user', 'admin_user.id', '=', 'actor_admin.user_id')
            ->addSelect('actor_user.name as actor_name', 'admin_user.name as admin_name');

        if ($actions !== null) {
            $query->whereIn('platform_audit_logs.action', $actions);
        }

        return $query
            ->orderByDesc('platform_audit_logs.created_at')
            ->orderByDesc('platform_audit_logs.id')
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (PlatformAuditLog $log): array => [
                'created_at' => $log->created_at?->toIso8601String(),
                'action' => (string) $log->action,
                'action_label' => PlatformAuditDirectory::ACTION_LABELS[$log->action] ?? (string) $log->action,
                'result' => (string) $log->result,
                'result_label' => PlatformAuditDirectory::RESULT_LABELS[$log->result] ?? 'Sin clasificar',
                'actor_name' => $log->actor_name === null && $log->admin_name === null
                    ? null
                    : (string) ($log->actor_name ?? $log->admin_name),
                'actor_role' => $log->actor_role === null ? null : (string) $log->actor_role,
                'entity_type_label' => $log->entity_type === null
                    ? null
                    : (PlatformAuditDirectory::ENTITY_TYPE_LABELS[$log->entity_type] ?? 'Recurso'),
            ])
            ->values()
            ->all();
    }

    private function recentOrganizations(): array
    {
        return Tenant::query()
            ->select([
                'tenants.public_id',
                'tenants.name',
                'tenants.slug',
                'tenants.is_active',
                'tenants.created_at',
            ])
            ->orderByDesc('tenants.created_at')
            ->orderBy('tenants.public_id')
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (Tenant $tenant): array => [
                'public_id' => (string) $tenant->public_id,
                'name' => (string) $tenant->name,
                'slug' => (string) $tenant->slug,
                'is_active' => (bool) $tenant->is_active,
                'created_at' => $tenant->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
