<?php

namespace App\Support\Platform;

use App\Models\Plan;
use App\Models\PlanVersion;

final class PlatformPlanLocator
{
    public function plan(string $publicId): Plan
    {
        return Plan::query()->where('public_id', $publicId)->firstOrFail();
    }

    public function version(string $planPublicId, string $versionPublicId): PlanVersion
    {
        $plan = $this->plan($planPublicId);

        return PlanVersion::query()
            ->where('public_id', $versionPublicId)
            ->where('plan_id', $plan->id)
            ->firstOrFail();
    }
}
