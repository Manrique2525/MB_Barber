<?php

namespace App\Services\Platform;

use App\Models\Plan;
use App\Models\PlanVersion;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformContext;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PlanDiscontinuationService
{
    public function __construct(private readonly PlatformContext $context) {}

    public function discontinuePlan(Plan $plan, string $reason): void
    {
        $normalizedReason = trim($reason);

        if ($normalizedReason === '') {
            throw new RuntimeException('Debes indicar el motivo de la descontinuación.');
        }

        DB::transaction(function () use ($plan, $normalizedReason): void {
            $lockedPlan = Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if ($lockedPlan->status === 'discontinued') {
                throw new RuntimeException('El plan ya está descontinuado.');
            }

            $publishedVersions = PlanVersion::query()
                ->where('plan_id', $lockedPlan->id)
                ->where('status', 'published')
                ->orderBy('version')
                ->lockForUpdate()
                ->get();

            $affectedVersions = $publishedVersions
                ->map(fn (PlanVersion $version): string => (string) $version->public_id)
                ->all();

            $before = [
                'status' => $lockedPlan->status,
                'version_public_ids' => $affectedVersions,
            ];

            foreach ($publishedVersions as $version) {
                $version->update(['status' => 'discontinued']);
            }

            $lockedPlan->update(['status' => 'discontinued']);

            PlatformAuditLogger::record(
                PlatformAuditLogger::PLAN_DISCONTINUED,
                'platform.plans',
                context: [
                    'operation' => 'plan_discontinuation.discontinue_plan',
                    'notes' => $normalizedReason,
                    'version_public_ids' => $affectedVersions,
                    'history' => 'preserved',
                    'organization_effect' => 'none',
                    'subscription_effect' => 'none',
                ],
                before: $before,
                after: [
                    'status' => 'discontinued',
                    'version_public_ids' => $affectedVersions,
                ],
                actorUserId: $this->context->userId,
                actorPlatformAdminId: $this->context->platformAdminId,
                actorRole: $this->context->role,
                entityType: 'plan',
                entityId: $lockedPlan->public_id,
                required: true,
            );
        });
    }

    public function discontinueVersion(PlanVersion $version, string $reason): void
    {
        $normalizedReason = trim($reason);

        if ($normalizedReason === '') {
            throw new RuntimeException('Debes indicar el motivo de la descontinuación.');
        }

        DB::transaction(function () use ($version, $normalizedReason): void {
            $lockedVersion = PlanVersion::query()
                ->whereKey($version->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVersion->status !== 'published') {
                throw new RuntimeException('Sólo pueden descontinuarse versiones publicadas.');
            }

            $lockedPlan = Plan::query()
                ->whereKey($lockedVersion->plan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = [
                'status' => $lockedVersion->status,
                'plan_status' => $lockedPlan->status,
            ];

            $lockedVersion->update(['status' => 'discontinued']);

            PlatformAuditLogger::record(
                PlatformAuditLogger::PLAN_VERSION_DISCONTINUED,
                'platform.plans.versions',
                context: [
                    'operation' => 'plan_discontinuation.discontinue_version',
                    'notes' => $normalizedReason,
                    'plan_public_id' => $lockedPlan->public_id,
                    'history' => 'preserved',
                    'organization_effect' => 'none',
                    'subscription_effect' => 'none',
                    'assignment_effect' => 'none',
                ],
                before: $before,
                after: [
                    'status' => 'discontinued',
                    'plan_status' => $lockedPlan->status,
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
}
