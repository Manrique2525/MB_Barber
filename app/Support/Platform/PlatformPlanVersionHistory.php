<?php

namespace App\Support\Platform;

use App\Models\Plan;
use App\Models\PlanVersion;

final class PlatformPlanVersionHistory
{
    public function __construct(private readonly PlatformContext $context) {}

    public function forPlan(string $planPublicId): array
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::PLANS_VIEW), 403);

        $plan = Plan::query()->where('public_id', $planPublicId)->firstOrFail();

        $current = PlanVersion::query()
            ->forPlan($plan)
            ->currentPublished()
            ->first();

        $relations = [
            'applications' => fn ($applications) => $applications->orderByDesc('created_at'),
        ];

        if (PlatformPlanCommercialSnapshot::available()) {
            $relations['limits'] = fn ($limits) => $limits;
        }

        return PlanVersion::query()
            ->forPlan($plan)
            ->with($relations)
            ->orderByDesc('version')
            ->get()
            ->map(fn ($version): array => [
                'public_id' => $version->public_id,
                'version' => $version->version,
                'label' => 'v'.$version->version,
                'summary' => $version->summary,
                'notes' => $version->notes,
                'status' => $version->status,
                'status_label' => PlatformPlanPresentation::versionStatusLabel(
                    (string) $version->status,
                    $current !== null && $current->public_id === $version->public_id,
                ),
                'is_current' => $current !== null && $current->public_id === $version->public_id,
                'published_at' => $version->published_at?->toIso8601String(),
                'scope' => $version->published_scope,
                'scope_label' => PlatformPlanPresentation::scopeLabel($version->published_scope),
                'commercial' => PlatformPlanCommercialSnapshot::forVersion($version),
                'created_at' => $version->created_at?->toIso8601String(),
                'applications' => $version->applications
                    ->map(fn ($application): array => [
                        'public_id' => $application->public_id,
                        'scope' => $application->scope,
                        'scope_label' => PlatformPlanPresentation::scopeLabel($application->scope),
                        'effective_at' => $application->effective_at?->toIso8601String(),
                        'notes' => $application->notes,
                        'created_at' => $application->created_at?->toIso8601String(),
                    ])
                    ->all(),
            ])
            ->all();
    }
}
