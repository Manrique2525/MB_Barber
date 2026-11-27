<?php

namespace App\Support\Platform;

use App\Models\Plan;
use App\Models\PlanVersion;

final class PlatformPlanDetails
{
    public function __construct(private readonly PlatformContext $context) {}

    public function find(string $publicId, bool $checkPermission = true): array
    {
        if ($checkPermission) {
            abort_unless($this->context->hasPermission(PlatformPermissionCatalog::PLANS_VIEW), 403);
        }

        $plan = Plan::query()
            ->where('public_id', $publicId)
            ->withCount([
                'versions as versions_count',
                'versions as published_versions_count' => fn ($query) => $query->where('status', 'published'),
            ])
            ->firstOrFail();

        $publishedQuery = PlanVersion::query()
            ->forPlan($plan)
            ->currentPublished();

        if (PlatformPlanCommercialSnapshot::available()) {
            $publishedQuery->with('limits');
        }

        $published = $publishedQuery->first();

        return [
            'public_id' => $plan->public_id,
            'key' => $plan->key,
            'name' => $plan->name,
            'description' => $plan->description,
            'status' => $plan->status,
            'status_label' => PlatformPlanPresentation::statusLabel(
                (string) $plan->status,
                (int) $plan->published_versions_count > 0,
            ),
            'versions_count' => (int) $plan->versions_count,
            'published_version' => $published === null ? null : [
                'public_id' => $published->public_id,
                'version' => $published->version,
                'summary' => $published->summary,
                'published_at' => $published->published_at?->toIso8601String(),
                'scope' => $published->published_scope,
                'scope_label' => PlatformPlanPresentation::scopeLabel($published->published_scope),
                'status_label' => PlatformPlanPresentation::versionStatusLabel((string) $published->status, true),
                'commercial' => PlatformPlanCommercialSnapshot::forVersion($published),
            ],
            'created_at' => $plan->created_at?->toIso8601String(),
            'updated_at' => $plan->updated_at?->toIso8601String(),
        ];
    }
}
