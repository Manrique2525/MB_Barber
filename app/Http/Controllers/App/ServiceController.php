<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\ServiceIndexRequest;
use App\Http\Requests\App\ServiceRequest;
use App\Models\Barber;
use App\Models\Service;
use App\Support\AuditLogger;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(ServiceIndexRequest $request, TenantContext $context): Response
    {
        $this->authorize('viewAny', Service::class);

        $filters = $request->validated();
        $query = Service::query();

        if ($filters['q'] !== '') {
            $search = addcslashes($filters['q'], '%_\\');

            $query->where(function ($services) use ($search): void {
                $services->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if ($filters['status'] !== 'all') {
            $query->where('is_active', $filters['status'] === 'active');
        }

        $services = $query->orderBy('name')
            ->paginate($filters['per_page'])
            ->withQueryString();

        $scale = $context->tenant()->currency_scale;
        $currency = $context->tenant()->currency_code;

        $services->through(fn (Service $service): array => $this->payload($service, $scale, $currency));

        return Inertia::render('App/Services/Index', [
            'services' => $services,
            'filters' => [
                'q' => $filters['q'],
                'status' => $filters['status'],
                'per_page' => $filters['per_page'],
            ],
            'summary' => $this->summary(),
        ]);
    }

    public function show(Request $request, string $tenantSlug, string $service, TenantContext $context): Response
    {
        $model = $this->findService($service);
        $this->authorize('view', $model);

        $canViewBarbers = $request->user()->can('viewAny', Barber::class);
        $barbers = [];

        if ($canViewBarbers && Schema::hasTable('barber_services')) {
            $barbers = $model->barbers()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
                ->map(fn (Barber $barber): array => [
                    'public_id' => $barber->public_id,
                    'full_name' => $barber->full_name,
                    'is_active' => $barber->is_active,
                ])
                ->all();
        }

        return Inertia::render('App/Services/Show', [
            'service' => $this->payload(
                $model,
                $context->tenant()->currency_scale,
                $context->tenant()->currency_code,
            ),
            'barbers' => $barbers,
            'can_view_barbers' => $canViewBarbers,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Service::class);

        return Inertia::render('App/Services/Create');
    }

    public function store(ServiceRequest $request, TenantContext $context): RedirectResponse
    {
        $tenant = $context->tenant();
        $data = $request->validated();

        $data['price_minor'] = Money::toMinor($data['price'], $tenant->currency_scale);
        unset($data['price']);
        $data['tax_included'] = $request->boolean('tax_included', true);
        $data['is_active'] = $request->boolean('is_active', true);

        $service = Service::query()->create($data);
        AuditLogger::log('service.created', 'services', 'success', auditable: $service, context: [
            'public_id' => $service->public_id,
            'name' => $service->name,
        ]);

        return redirect($this->tenantRoute('app.services.index'))
            ->with('success', 'Servicio creado.');
    }

    public function edit(string $tenantSlug, string $service, TenantContext $context): Response
    {
        $model = $this->findService($service);
        $this->authorize('update', $model);

        return Inertia::render('App/Services/Edit', [
            'service' => $this->payload(
                $model,
                $context->tenant()->currency_scale,
                $context->tenant()->currency_code,
            ),
        ]);
    }

    public function update(
        ServiceRequest $request,
        string $tenantSlug,
        string $service,
        TenantContext $context,
    ): RedirectResponse {
        $model = $this->findService($service);
        $this->authorize('update', $model);

        $tenant = $context->tenant();
        $data = $request->validated();

        $data['price_minor'] = Money::toMinor($data['price'], $tenant->currency_scale);
        unset($data['price']);

        if ($request->exists('tax_included')) {
            $data['tax_included'] = $request->boolean('tax_included');
        }

        if ($request->exists('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $before = [
            'name' => $model->name,
            'price_minor' => $model->price_minor,
            'duration_minutes' => $model->duration_minutes,
            'is_active' => $model->is_active,
        ];

        $model->update($data);
        AuditLogger::log('service.updated', 'services', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->name,
            'before' => $before,
            'after' => [
                'name' => $model->name,
                'price_minor' => $model->price_minor,
                'duration_minutes' => $model->duration_minutes,
                'is_active' => $model->is_active,
            ],
        ]);

        return redirect($this->tenantRoute('app.services.index'))
            ->with('success', 'Servicio actualizado.');
    }

    public function toggle(Request $request, string $tenantSlug, string $service): RedirectResponse
    {
        $model = $this->findService($service);
        $this->authorize('update', $model);

        $isActive = ! $model->is_active;
        $model->update(['is_active' => $isActive]);

        AuditLogger::log(
            $isActive ? 'service.activated' : 'service.deactivated',
            'services',
            'success',
            auditable: $model,
            context: [
                'public_id' => $model->public_id,
                'name' => $model->name,
                'is_active' => $isActive,
            ],
        );

        $url = $this->tenantRoute('app.services.index');
        $query = array_filter(
            $request->only(['q', 'status', 'per_page', 'page']),
            fn ($value): bool => $value !== null && $value !== '',
        );

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect($url)
            ->with('success', $isActive ? 'Servicio activado.' : 'Servicio desactivado.');
    }

    public function destroy(string $tenantSlug, string $service): RedirectResponse
    {
        $model = $this->findService($service);
        $this->authorize('delete', $model);

        try {
            $model->delete();
        } catch (QueryException $exception) {
            report($exception);
            AuditLogger::log('service.delete_blocked', 'services', 'blocked', auditable: $model, context: [
                'public_id' => $model->public_id,
                'name' => $model->name,
                'reason' => 'related_records',
            ]);

            return redirect($this->tenantRoute('app.services.index'))
                ->with('error', 'No se puede eliminar el servicio porque tiene registros asociados.');
        }

        AuditLogger::log('service.deleted', 'services', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->name,
        ]);

        return redirect($this->tenantRoute('app.services.index'))
            ->with('success', 'Servicio eliminado.');
    }

    private function findService(string $publicId): Service
    {
        return Service::query()->where('public_id', $publicId)->firstOrFail();
    }

    /** @return array<string, int> */
    private function summary(): array
    {
        return [
            'total' => Service::query()->count(),
            'active' => Service::query()->where('is_active', true)->count(),
            'inactive' => Service::query()->where('is_active', false)->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function payload(Service $service, int $scale, string $currency): array
    {
        return [
            'public_id' => $service->public_id,
            'name' => $service->name,
            'description' => $service->description,
            'duration_minutes' => $service->duration_minutes,
            'buffer_before_minutes' => $service->buffer_before_minutes,
            'buffer_after_minutes' => $service->buffer_after_minutes,
            'price' => Money::decimal($service->price_minor, $scale),
            'price_display' => Money::format($service->price_minor, $currency, $scale),
            'tax_included' => $service->tax_included,
            'is_active' => $service->is_active,
            'created_at' => $service->created_at?->toIso8601String(),
            'updated_at' => $service->updated_at?->toIso8601String(),
        ];
    }
}
