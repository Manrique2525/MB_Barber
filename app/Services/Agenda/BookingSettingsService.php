<?php

namespace App\Services\Agenda;

use App\Models\BookingSetting;
use App\Models\Branch;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;

class BookingSettingsService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly BookingSettingsResolver $settingsResolver,
    ) {}

    public function getGlobal(): ?BookingSetting
    {
        return BookingSetting::query()->whereNull('branch_id')->first();
    }

    public function getForBranch(Branch $branch): ?BookingSetting
    {
        $this->assertBranch($branch);

        return BookingSetting::query()->where('branch_id', $branch->id)->first();
    }

    /** @param array<string, mixed> $data */
    public function saveGlobal(array $data): BookingSetting
    {
        $setting = BookingSetting::query()->firstOrNew(['tenant_id' => $this->tenantId(), 'branch_id' => null]);
        $setting->fill($this->normalize($data));
        $setting->tenant_id = $this->tenantId();
        $setting->branch_id = null;
        $setting->save();
        $this->settingsResolver->forget($this->tenantId());

        AuditLogger::log('booking_settings.saved', 'booking_settings', 'success', auditable: $setting, context: [
            'scope' => 'global',
            'public_id' => $setting->public_id,
            'branch_id' => null,
        ]);

        return $setting;
    }

    /** @param array<string, mixed> $data */
    public function saveForBranch(Branch $branch, array $data): BookingSetting
    {
        $this->assertBranch($branch);

        $setting = BookingSetting::query()->firstOrNew(['tenant_id' => $this->tenantId(), 'branch_id' => $branch->id]);
        $setting->fill($this->normalize($data));
        $setting->tenant_id = $this->tenantId();
        $setting->branch_id = $branch->id;
        $setting->save();
        $this->settingsResolver->forget($this->tenantId(), $branch->id);

        AuditLogger::log('booking_settings.saved', 'booking_settings', 'success', auditable: $setting, context: [
            'scope' => 'branch',
            'branch_public_id' => $branch->public_id,
            'branch_id' => $branch->id,
            'public_id' => $setting->public_id,
        ]);

        return $setting;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalize(array $data): array
    {
        $allowed = [
            'slot_interval_minutes', 'min_booking_notice_minutes', 'max_booking_horizon_days',
            'cancellation_window_minutes', 'no_show_tolerance_minutes', 'allow_public_booking',
            'default_assignment_mode', 'allow_midnight_crossing', 'is_active',
        ];

        return array_intersect_key($data, array_flip($allowed));
    }

    private function tenantId(): int
    {
        $tenantId = $this->tenantContext->tenantId();
        if ($tenantId === null) {
            throw ValidationException::withMessages(['tenant' => 'No hay contexto de tenant activo.']);
        }

        return $tenantId;
    }

    private function assertBranch(Branch $branch): void
    {
        if ((int) $branch->tenant_id !== $this->tenantId()) {
            abort(404);
        }
    }
}
