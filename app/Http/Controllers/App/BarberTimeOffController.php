<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\BarberTimeOffs\StoreBarberTimeOffRequest;
use App\Http\Requests\App\BarberTimeOffs\UpdateBarberTimeOffRequest;
use App\Models\Barber;
use App\Models\BarberTimeOff;
use App\Models\Branch;
use App\Services\Agenda\BarberTimeOffService;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BarberTimeOffController extends Controller
{
    public function index(string $tenantSlug, string $barber, BarberTimeOffService $service, TenantTimezoneResolver $tz, TenantContext $context): Response
    {
        $this->authorize('viewAny', BarberTimeOff::class);
        $model = $this->findAuthorizedBarber($barber, $context);
        $timezone = $tz->resolve($context->tenant());

        return Inertia::render('App/TimeOffs/Index', [
            'barber' => ['public_id' => $model->public_id, 'full_name' => $model->full_name, 'is_active' => $model->is_active],
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(['public_id', 'name'])->map(fn ($b) => ['public_id' => $b->public_id, 'name' => $b->name])->values(),
            'timezone' => $timezone,
            'timeOffs' => $service->forBarber($model)->map(fn (BarberTimeOff $t) => [
                'public_id' => $t->public_id,
                'branch' => $t->branch ? ['public_id' => $t->branch->public_id, 'name' => $t->branch->name] : null,
                'type' => $t->type,
                'start_at_utc' => $t->start_at_utc?->toIso8601String(),
                'end_at_utc' => $t->end_at_utc?->toIso8601String(),
                'start_local' => $tz->toLocal($t->start_at_utc, $t->local_timezone ?: $timezone)->format('Y-m-d H:i'),
                'end_local' => $tz->toLocal($t->end_at_utc, $t->local_timezone ?: $timezone)->format('Y-m-d H:i'),
                'local_timezone' => $t->local_timezone,
                'reason' => $t->reason,
            ])->values(),
        ]);
    }

    public function store(StoreBarberTimeOffRequest $request, string $tenantSlug, string $barber, BarberTimeOffService $service, TenantContext $context): RedirectResponse
    {
        $model = $this->findBarberForManagement($barber, $context);
        $this->authorize('create', BarberTimeOff::class);
        $service->create($model, $request->validated());

        return redirect($this->route($model))->with('success', 'Ausencia registrada.');
    }

    public function update(UpdateBarberTimeOffRequest $request, string $tenantSlug, string $barber, string $timeOff, BarberTimeOffService $service, TenantContext $context): RedirectResponse
    {
        $model = $this->findBarberForManagement($barber, $context);
        $timeOffModel = BarberTimeOff::query()->where('public_id', $timeOff)->where('barber_id', $model->id)->firstOrFail();
        $this->authorize('update', $timeOffModel);
        $service->update($timeOffModel, $request->validated());

        return redirect($this->route($model))->with('success', 'Ausencia actualizada.');
    }

    public function destroy(string $tenantSlug, string $barber, string $timeOff, BarberTimeOffService $service, TenantContext $context): RedirectResponse
    {
        $model = $this->findBarberForManagement($barber, $context);
        $timeOffModel = BarberTimeOff::query()->where('public_id', $timeOff)->where('barber_id', $model->id)->firstOrFail();
        $this->authorize('delete', $timeOffModel);
        $service->delete($timeOffModel);

        return redirect($this->route($model))->with('success', 'Ausencia eliminada.');
    }

    private function findAuthorizedBarber(string $publicId, TenantContext $context): Barber
    {
        $model = Barber::query()->where('public_id', $publicId)->firstOrFail();

        if ($context->mustLimitToOwnBarber()) {
            $own = $context->ownBarber();
            abort_if($own === null || $own->id !== $model->id, 403, 'No puedes consultar ausencias de otro barbero.');
        }

        return $model;
    }

    private function findBarberForManagement(string $publicId, TenantContext $context): Barber
    {
        $model = Barber::query()->where('public_id', $publicId)->firstOrFail();
        abort_if($context->mustLimitToOwnBarber(), 403);

        return $model;
    }

    private function route(Barber $barber): string
    {
        return route('app.barbers.time-offs.index', ['tenantSlug' => app(TenantContext::class)->tenant()->slug, 'barber' => $barber->public_id]);
    }
}
