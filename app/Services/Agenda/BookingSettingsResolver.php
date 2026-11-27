<?php

namespace App\Services\Agenda;

use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Tenant;
use App\Support\TenantContext;

class BookingSettingsResolver
{
    /** @var array<string, array<string, mixed>> */
    private array $cache = [];

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'slot_interval_minutes' => 15,
            'min_booking_notice_minutes' => 120,
            'max_booking_horizon_days' => 60,
            'cancellation_window_minutes' => 120,
            'no_show_tolerance_minutes' => 15,
            'allow_public_booking' => false,
            'default_assignment_mode' => 'manual',
            'allow_midnight_crossing' => false,
            'is_active' => true,
        ];
    }

    public function forget(?int $tenantId = null, ?int $branchId = null): void
    {
        if ($tenantId === null) {
            $this->cache = [];

            return;
        }

        unset($this->cache[$tenantId.':global']);
        if ($branchId !== null) {
            unset($this->cache[$tenantId.':'.$branchId]);

            return;
        }

        foreach (array_keys($this->cache) as $key) {
            if (str_starts_with($key, $tenantId.':')) {
                unset($this->cache[$key]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function resolve(?Tenant $tenant = null, ?Branch $branch = null): array
    {
        $tenant ??= app(TenantContext::class)->tenant();
        $tenantId = $tenant?->id ?? $branch?->tenant_id;

        if ($tenantId === null) {
            return $this->defaults();
        }

        $branchId = $branch?->id;
        $cacheKey = $tenantId.':'.($branchId ?? 'global');

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $settings = BookingSetting::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('branch_id');
                if ($branchId !== null) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->get();

        $global = $settings->firstWhere('branch_id', null);
        $branchSetting = $branchId !== null ? $settings->firstWhere('branch_id', $branchId) : null;
        $effective = $this->merge($global, $branchSetting);
        $effective['tenant_id'] = $tenantId;
        $effective['branch_id'] = $branchId;
        $effective['source'] = $branchSetting !== null ? 'branch' : ($global !== null ? 'tenant' : 'defaults');

        return $this->cache[$cacheKey] = $effective;
    }

    /** @return array<string, mixed> */
    public function forBranchId(int $tenantId, ?int $branchId): array
    {
        $branch = $branchId !== null
            ? Branch::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->find($branchId)
            : null;
        $tenant = Tenant::query()->find($tenantId);

        return $this->resolve($tenant, $branch);
    }

    /** @return array<string, mixed> */
    private function merge(?BookingSetting $global, ?BookingSetting $branch): array
    {
        $defaults = $this->defaults();
        $globalArr = $global ? $this->toArray($global) : [];
        $branchArr = $branch ? $this->toArray($branch) : [];

        return array_merge($defaults, $globalArr, $branchArr);
    }

    /** @return array<string, mixed> */
    private function toArray(BookingSetting $setting): array
    {
        return [
            'id' => $setting->id,
            'public_id' => $setting->public_id,
            'slot_interval_minutes' => $setting->slot_interval_minutes,
            'min_booking_notice_minutes' => $setting->min_booking_notice_minutes,
            'max_booking_horizon_days' => $setting->max_booking_horizon_days,
            'cancellation_window_minutes' => $setting->cancellation_window_minutes,
            'no_show_tolerance_minutes' => $setting->no_show_tolerance_minutes,
            'allow_public_booking' => (bool) $setting->allow_public_booking,
            'default_assignment_mode' => $setting->default_assignment_mode,
            'allow_midnight_crossing' => (bool) $setting->allow_midnight_crossing,
            'is_active' => (bool) $setting->is_active,
        ];
    }
}
