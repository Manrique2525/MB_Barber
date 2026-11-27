<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\BarberSchedules\StoreBarberScheduleRequest;
use App\Http\Requests\App\BarberSchedules\UpdateBarberScheduleRequest;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Services\Agenda\BarberScheduleService;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BarberScheduleController extends Controller
{
    public function index(string $tenantSlug, string $barber, BarberScheduleService $service, TenantContext $context, TenantTimezoneResolver $timezones): Response
    {
        $this->authorize('viewAny', BarberSchedule::class);
        $model = $this->findAuthorizedBarber($barber, $context);
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get(['public_id', 'name', 'timezone']);

        return Inertia::render('App/Schedules/Index', [
            'barber' => $this->barberPayload($model),
            'branches' => $branches->map(fn ($b) => ['public_id' => $b->public_id, 'name' => $b->name])->values(),
            'branch_timezones' => $branches->mapWithKeys(fn (Branch $b) => [
                $b->public_id => $timezones->resolve($context->tenant(), $b),
            ])->all(),
            'timezone' => $timezones->resolve($context->tenant()),
            'schedules' => $service->forBarber($model)->map(fn (BarberSchedule $s) => $this->payload($s))->values(),
        ]);
    }

    public function store(StoreBarberScheduleRequest $request, string $tenantSlug, string $barber, BarberScheduleService $service, TenantContext $context): RedirectResponse
    {
        $model = $this->findBarberForManagement($barber, $context);
        $this->authorize('create', BarberSchedule::class);
        $service->create($model, $request->validated());

        return redirect($this->barberRoute('app.barbers.schedules.index', $model))->with('success', 'Horario creado.');
    }

    public function update(UpdateBarberScheduleRequest $request, string $tenantSlug, string $barber, string $schedule, BarberScheduleService $service, TenantContext $context): RedirectResponse
    {
        $model = $this->findBarberForManagement($barber, $context);
        $scheduleModel = BarberSchedule::query()->where('public_id', $schedule)->where('barber_id', $model->id)->firstOrFail();
        $this->authorize('update', $scheduleModel);
        $service->update($scheduleModel, $request->validated());

        return redirect($this->barberRoute('app.barbers.schedules.index', $model))->with('success', 'Horario actualizado.');
    }

    public function destroy(string $tenantSlug, string $barber, string $schedule, BarberScheduleService $service, TenantContext $context): RedirectResponse
    {
        $model = $this->findBarberForManagement($barber, $context);
        $scheduleModel = BarberSchedule::query()->where('public_id', $schedule)->where('barber_id', $model->id)->firstOrFail();
        $this->authorize('delete', $scheduleModel);
        $service->delete($scheduleModel);

        return redirect($this->barberRoute('app.barbers.schedules.index', $model))->with('success', 'Horario eliminado.');
    }

    private function findAuthorizedBarber(string $publicId, TenantContext $context): Barber
    {
        $model = Barber::query()->where('public_id', $publicId)->firstOrFail();

        if ($context->mustLimitToOwnBarber()) {
            $own = $context->ownBarber();
            abort_if($own === null || $own->id !== $model->id, 403, 'No puedes consultar horarios de otro barbero.');
        }

        return $model;
    }

    private function findBarberForManagement(string $publicId, TenantContext $context): Barber
    {
        $model = Barber::query()->where('public_id', $publicId)->firstOrFail();
        abort_if($context->mustLimitToOwnBarber(), 403);

        return $model;
    }

    /** @return array<string,mixed> */
    private function barberPayload(Barber $barber): array
    {
        return ['public_id' => $barber->public_id, 'full_name' => $barber->full_name, 'is_active' => $barber->is_active];
    }

    /** @return array<string,mixed> */
    private function payload(BarberSchedule $s): array
    {
        return [
            'public_id' => $s->public_id,
            'branch' => ['public_id' => $s->branch?->public_id, 'name' => $s->branch?->name],
            'day_of_week' => $s->day_of_week,
            'start_time_local' => substr((string) $s->start_time_local, 0, 5),
            'end_time_local' => substr((string) $s->end_time_local, 0, 5),
            'crosses_midnight' => $s->crosses_midnight,
            'is_active' => $s->is_active,
            'effective_from' => $s->effective_from?->toDateString(),
            'effective_until' => $s->effective_until?->toDateString(),
        ];
    }

    private function barberRoute(string $name, Barber $barber): string
    {
        return route($name, ['tenantSlug' => app(TenantContext::class)->tenant()->slug, 'barber' => $barber->public_id]);
    }
}
