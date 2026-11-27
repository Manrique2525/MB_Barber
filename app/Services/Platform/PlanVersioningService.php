<?php

namespace App\Services\Platform;

use App\Models\Plan;
use App\Models\PlanVersion;
use App\Support\Platform\PlanVersionCommercial;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPlanCommercialSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PlanVersioningService
{
    public function __construct(
        private readonly PlatformContext $context,
        private readonly PlanChangeScopeService $scopeService,
    ) {}

    public function createDraft(
        Plan $plan,
        string $summary,
        ?string $notes,
        array $commercial,
    ): PlanVersion {
        if (! PlatformPlanCommercialSnapshot::available()) {
            throw new RuntimeException('La gestión comercial de versiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $normalizedCommercial = PlanVersionCommercial::normalize($commercial);
        $normalizedSummary = trim($summary);
        $normalizedNotes = $notes === null ? null : trim($notes);

        return DB::transaction(function () use (
            $plan,
            $normalizedSummary,
            $normalizedNotes,
            $normalizedCommercial,
        ): PlanVersion {
            $lockedPlan = Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedPlan->status, ['archived', 'discontinued'], true)) {
                throw new RuntimeException('No pueden crearse versiones para un plan archivado o descontinuado.');
            }

            $nextVersion = (int) PlanVersion::query()->where('plan_id', $lockedPlan->id)->max('version') + 1;

            $version = PlanVersion::query()->create([
                'plan_id' => $lockedPlan->id,
                'version' => $nextVersion,
                'summary' => $normalizedSummary,
                'notes' => $normalizedNotes === '' ? null : $normalizedNotes,
                'monthly_price_minor' => $normalizedCommercial['monthly_price_minor'],
                'annual_price_minor' => $normalizedCommercial['annual_price_minor'],
                'currency_code' => $normalizedCommercial['currency_code'],
                'billing_period' => $normalizedCommercial['billing_period'],
                'status' => 'draft',
                'created_by_platform_admin_id' => $this->context->platformAdminId,
            ]);

            foreach ($normalizedCommercial['limits'] as $limit) {
                $version->limits()->create($limit);
            }

            PlatformAuditLogger::record(
                PlatformAuditLogger::PLAN_VERSION_CREATED,
                'platform.plans.versions',
                context: ['operation' => 'plan_versioning.create_draft'],
                after: [
                    'version' => $version->version,
                    'summary' => $version->summary,
                    'notes' => $version->notes,
                    'monthly_price_minor' => $version->monthly_price_minor,
                    'annual_price_minor' => $version->annual_price_minor,
                    'currency_code' => $version->currency_code,
                    'billing_period' => $version->billing_period,
                    'limits' => $normalizedCommercial['limits'],
                    'status' => $version->status,
                ],
                actorUserId: $this->context->userId,
                actorPlatformAdminId: $this->context->platformAdminId,
                actorRole: $this->context->role,
                entityType: 'plan_version',
                entityId: $version->public_id,
                required: true,
            );

            return $version;
        });
    }

    public function publish(
        PlanVersion $version,
        string $scope,
        string $notes,
        ?CarbonImmutable $effectiveAt,
    ): void {
        if (! PlatformPlanCommercialSnapshot::available()) {
            throw new RuntimeException('La gestión comercial de versiones no está disponible hasta aplicar la migración correspondiente.');
        }

        if (! in_array($scope, PlanChangeScopeService::values(), true)) {
            throw new RuntimeException('El alcance de la publicación no es válido.');
        }

        if ($scope === PlanChangeScopeService::SCOPE_IMMEDIATE && $effectiveAt === null) {
            throw new RuntimeException('El alcance inmediato requiere una fecha indicada.');
        }

        DB::transaction(function () use ($version, $scope, $notes, $effectiveAt): void {
            $lockedVersion = PlanVersion::query()
                ->with('limits')
                ->whereKey($version->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVersion->status !== 'draft') {
                throw new RuntimeException('La versión ya no está disponible para publicación.');
            }

            $this->assertCommercialComplete($lockedVersion);

            $lockedPlan = Plan::query()->whereKey($lockedVersion->plan_id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedPlan->status, ['archived', 'discontinued'], true)) {
                throw new RuntimeException('No puede publicarse una versión de un plan archivado o descontinuado.');
            }

            $commercial = PlatformPlanCommercialSnapshot::forVersion($lockedVersion);

            $before = [
                'status' => $lockedVersion->status,
                'published_at' => $lockedVersion->published_at?->toIso8601String(),
                'published_scope' => $lockedVersion->published_scope,
                'plan_status' => $lockedPlan->status,
                'commercial' => $commercial,
            ];

            $lockedVersion->update([
                'status' => 'published',
                'published_scope' => $scope,
                'published_at' => now(),
                'published_by_platform_admin_id' => $this->context->platformAdminId,
            ]);

            $lockedPlan->update(['status' => 'active']);

            $this->scopeService->record($lockedVersion, $scope, $notes, $effectiveAt);

            PlatformAuditLogger::record(
                PlatformAuditLogger::PLAN_VERSION_PUBLISHED,
                'platform.plans.versions',
                context: [
                    'operation' => 'plan_versioning.publish',
                    'scope' => $scope,
                    'effective_at' => $effectiveAt?->toIso8601String(),
                    'notes' => $notes,
                    'subscription_effect' => 'none',
                    'enforcement_effect' => 'none',
                ],
                before: $before,
                after: [
                    'status' => 'published',
                    'published_scope' => $scope,
                    'plan_status' => 'active',
                    'commercial' => $commercial,
                ],
                actorUserId: $this->context->userId,
                actorPlatformAdminId: $this->context->platformAdminId,
                actorRole: $this->context->role,
                entityType: 'plan_version',
                entityId: $lockedVersion->public_id,
                required: true,
            );
        });
    }

    private function assertCommercialComplete(PlanVersion $version): void
    {
        if ($version->currency_code !== PlanVersionCommercial::CURRENCY_MXN
            || ! in_array((string) $version->billing_period, [
                PlanVersionCommercial::PERIOD_MONTHLY,
                PlanVersionCommercial::PERIOD_ANNUAL,
            ], true)
            || $version->monthly_price_minor === null
            || $version->annual_price_minor === null) {
            throw new RuntimeException('La versión no tiene datos comerciales completos y no puede publicarse.');
        }
    }
}
