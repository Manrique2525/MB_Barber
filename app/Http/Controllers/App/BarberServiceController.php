<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\BarberServicesRequest;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Service;
use App\Support\AuditLogger;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BarberServiceController extends Controller
{
    public function edit(string $tenantSlug, string $barber): Response|RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'La asignación de servicios no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('update', $model);

        $tenant = app(TenantContext::class)->tenant();

        $services = Service::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'public_id' => $service->public_id,
                'name' => $service->name,
                'is_active' => $service->is_active,
                'price_display' => Money::format(
                    $service->price_minor,
                    $tenant->currency_code,
                    $tenant->currency_scale,
                ),
            ])
            ->all();

        return Inertia::render('App/Barbers/Services', [
            'barber' => [
                'public_id' => $model->public_id,
                'full_name' => $model->full_name,
                'is_active' => $model->is_active,
            ],
            'services' => $services,
            'assigned_service_ids' => $model->services()->pluck('services.public_id')->all(),
        ]);
    }

    public function update(BarberServicesRequest $request, string $tenantSlug, string $barber): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'La asignación de servicios no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('update', $model);

        $publicIds = array_values(array_unique($request->validated()['services']));
        $serviceIds = Service::query()
            ->whereIn('public_id', $publicIds)
            ->pluck('id', 'public_id');

        if ($serviceIds->count() !== count($publicIds)) {
            throw ValidationException::withMessages([
                'services' => 'Uno o más servicios no pertenecen a esta organización.',
            ]);
        }

        $before = $model->services()->pluck('services.public_id')->sort()->values()->all();

        DB::transaction(function () use ($model, $serviceIds): void {
            BarberService::query()->where('barber_id', $model->id)->delete();

            foreach ($serviceIds as $serviceId) {
                BarberService::query()->create([
                    'barber_id' => $model->id,
                    'service_id' => $serviceId,
                ]);
            }
        });

        $after = $publicIds;
        sort($after);

        AuditLogger::log('barber.services_updated', 'barbers', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->full_name,
            'before' => $before,
            'after' => $after,
        ]);

        return redirect(route('app.barbers.show', [
            'tenantSlug' => app(TenantContext::class)->tenant()->slug,
            'barber' => $model->public_id,
        ]))->with('success', 'Servicios asignados actualizados.');
    }

    private function findBarber(string $publicId): Barber
    {
        return Barber::query()->where('public_id', $publicId)->firstOrFail();
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('barber_services');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
