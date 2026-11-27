<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\BookingSettings\UpdateBookingSettingRequest;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Services\Agenda\BookingSettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BookingSettingsController extends Controller
{
    public function edit(): Response
    {
        $this->authorize('viewAny', BookingSetting::class);

        $global = BookingSetting::query()->whereNull('branch_id')->first();
        $branches = Branch::query()->orderBy('name')->get(['id', 'public_id', 'name', 'is_active']);
        $branchSettings = BookingSetting::query()->whereNotNull('branch_id')->get()->keyBy('branch_id');

        return Inertia::render('App/BookingSettings/Edit', [
            'globalSetting' => $global ? $this->payload($global) : null,
            'branches' => $branches->map(fn (Branch $b) => [
                'public_id' => $b->public_id,
                'name' => $b->name,
                'is_active' => $b->is_active,
                'setting' => isset($branchSettings[$b->id]) ? $this->payload($branchSettings[$b->id]) : null,
            ])->values(),
            'defaults' => [
                'slot_interval_minutes' => 15,
                'min_booking_notice_minutes' => 120,
                'max_booking_horizon_days' => 60,
                'cancellation_window_minutes' => 120,
                'no_show_tolerance_minutes' => 15,
                'allow_public_booking' => false,
                'default_assignment_mode' => 'manual',
                'allow_midnight_crossing' => false,
                'is_active' => true,
            ],
        ]);
    }

    public function update(UpdateBookingSettingRequest $request, BookingSettingsService $service): RedirectResponse
    {
        $this->authorize('update', BookingSetting::class);

        $service->saveGlobal($request->validated());

        return redirect($this->tenantRoute('app.booking-settings.edit'))->with('success', 'Configuración global de reservaciones actualizada.');
    }

    public function updateBranch(UpdateBookingSettingRequest $request, string $tenantSlug, string $branch, BookingSettingsService $service): RedirectResponse
    {
        $this->authorize('update', BookingSetting::class);
        $branchModel = Branch::query()->where('public_id', $branch)->firstOrFail();
        $service->saveForBranch($branchModel, $request->validated());

        return redirect($this->tenantRoute('app.booking-settings.edit'))->with('success', 'Configuración de sucursal actualizada.');
    }

    /** @return array<string, mixed> */
    private function payload(BookingSetting $setting): array
    {
        return [
            'public_id' => $setting->public_id,
            'branch_id' => $setting->branch_id,
            'slot_interval_minutes' => $setting->slot_interval_minutes,
            'min_booking_notice_minutes' => $setting->min_booking_notice_minutes,
            'max_booking_horizon_days' => $setting->max_booking_horizon_days,
            'cancellation_window_minutes' => $setting->cancellation_window_minutes,
            'no_show_tolerance_minutes' => $setting->no_show_tolerance_minutes,
            'allow_public_booking' => $setting->allow_public_booking,
            'default_assignment_mode' => $setting->default_assignment_mode,
            'allow_midnight_crossing' => $setting->allow_midnight_crossing,
            'is_active' => $setting->is_active,
        ];
    }
}
