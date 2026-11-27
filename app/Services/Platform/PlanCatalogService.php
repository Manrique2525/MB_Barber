<?php

namespace App\Services\Platform;

use App\Models\Plan;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class PlanCatalogService
{
    public function __construct(private readonly PlatformContext $context) {}

    public function create(string $name, string $key, ?string $description): Plan
    {
        $normalizedKey = Str::lower(trim($key));
        $normalizedName = trim($name);
        $normalizedDescription = $description === null ? null : trim($description);

        return DB::transaction(function () use ($normalizedName, $normalizedKey, $normalizedDescription): Plan {
            if (Plan::query()->where('key', $normalizedKey)->exists()) {
                throw new RuntimeException('Ya existe un plan con ese identificador.');
            }

            $plan = Plan::query()->create([
                'key' => $normalizedKey,
                'name' => $normalizedName,
                'description' => $normalizedDescription === '' ? null : $normalizedDescription,
                'status' => 'draft',
                'created_by_platform_admin_id' => $this->context->platformAdminId,
            ]);

            PlatformAuditLogger::record(
                PlatformAuditLogger::PLAN_CREATED,
                'platform.plans',
                context: ['operation' => 'plan_catalog.create'],
                after: [
                    'key' => $plan->key,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'status' => $plan->status,
                ],
                actorUserId: $this->context->userId,
                actorPlatformAdminId: $this->context->platformAdminId,
                actorRole: $this->context->role,
                entityType: 'plan',
                entityId: $plan->public_id,
                required: true,
            );

            return $plan;
        });
    }

    public function update(Plan $plan, string $name, ?string $description): void
    {
        $normalizedName = trim($name);
        $normalizedDescription = $description === null ? null : trim($description);

        DB::transaction(function () use ($plan, $normalizedName, $normalizedDescription): void {
            $lockedPlan = Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedPlan->status, ['archived', 'discontinued'], true)) {
                throw new RuntimeException('Este plan ya no puede editarse.');
            }

            $before = [
                'name' => $lockedPlan->name,
                'description' => $lockedPlan->description,
            ];

            $lockedPlan->update([
                'name' => $normalizedName,
                'description' => $normalizedDescription === '' ? null : $normalizedDescription,
            ]);

            PlatformAuditLogger::record(
                PlatformAuditLogger::PLAN_UPDATED,
                'platform.plans',
                context: ['operation' => 'plan_catalog.update'],
                before: $before,
                after: [
                    'name' => $lockedPlan->name,
                    'description' => $lockedPlan->description,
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
}
