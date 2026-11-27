<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\BarberIndexRequest;
use App\Http\Requests\App\BarberRequest;
use App\Models\Barber;
use App\Models\TenantMembership;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BarberController extends Controller
{
    public function index(BarberIndexRequest $request): Response|RedirectResponse
    {
        $this->authorize('viewAny', Barber::class);

        if (! $this->barbersTableReady()) {
            return $this->unavailable($request);
        }

        $filters = $request->validated();

        try {
            $barbers = Barber::query()
                ->with('user')
                ->when($filters['q'] !== '', function ($query) use ($filters): void {
                    $search = addcslashes($filters['q'], '%_\\');

                    $query->where(function ($query) use ($search): void {
                        $query
                            ->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')
                            ->orWhere('phone', 'like', '%'.$search.'%');
                    });
                })
                ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
                ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->paginate($filters['per_page'])
                ->withQueryString();

            $barbers->through(fn (Barber $barber): array => $this->payload($barber));

            return Inertia::render('App/Barbers/Index', [
                'barbers' => $barbers,
                'filters' => [
                    'q' => $filters['q'],
                    'status' => $filters['status'],
                    'per_page' => $filters['per_page'],
                ],
                'summary' => $this->summary(),
                'available' => true,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return $this->unavailable($request);
        }
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $this->authorize('create', Barber::class);

        if (! $this->barbersTableReady()) {
            return $this->unavailable($request);
        }

        return Inertia::render('App/Barbers/Create', [
            'members' => $this->memberOptions(),
        ]);
    }

    public function store(BarberRequest $request): RedirectResponse
    {
        if (! $this->barbersTableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.');
        }

        $data = $this->normalize($request->validated());
        $data['is_active'] = $request->boolean('is_active', true);

        $barber = Barber::query()->create($data);
        AuditLogger::log('barber.created', 'barbers', 'success', auditable: $barber, context: [
            'public_id' => $barber->public_id,
            'name' => $barber->full_name,
        ]);

        return redirect($this->tenantRoute('app.barbers.index'))
            ->with('success', 'Barbero creado.');
    }

    public function show(string $tenantSlug, string $barber): Response|RedirectResponse
    {
        if (! $this->barbersTableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('view', $model);

        $services = [];

        if ($this->pivotTableReady()) {
            $services = $model->services()
                ->orderBy('name')
                ->get()
                ->map(fn ($service): array => [
                    'public_id' => $service->public_id,
                    'name' => $service->name,
                    'is_active' => $service->is_active,
                ])
                ->all();
        }

        return Inertia::render('App/Barbers/Show', [
            'barber' => $this->payload($model),
            'services' => $services,
        ]);
    }

    public function edit(string $tenantSlug, string $barber): Response|RedirectResponse
    {
        if (! $this->barbersTableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('update', $model);

        return Inertia::render('App/Barbers/Edit', [
            'barber' => $this->payload($model),
            'members' => $this->memberOptions($model),
        ]);
    }

    public function update(BarberRequest $request, string $tenantSlug, string $barber): RedirectResponse
    {
        if (! $this->barbersTableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('update', $model);

        $wasActive = $model->is_active;
        $data = $this->normalize($request->validated());

        if ($request->exists('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $model->update($data);

        AuditLogger::log('barber.updated', 'barbers', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->full_name,
        ]);

        if ($wasActive !== $model->is_active) {
            AuditLogger::log(
                $model->is_active ? 'barber.activated' : 'barber.deactivated',
                'barbers',
                'success',
                auditable: $model,
                context: [
                    'public_id' => $model->public_id,
                    'name' => $model->full_name,
                ],
            );
        }

        return redirect($this->tenantRoute('app.barbers.index'))
            ->with('success', 'Barbero actualizado.');
    }

    public function toggle(Request $request, string $tenantSlug, string $barber): RedirectResponse
    {
        if (! $this->barbersTableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('update', $model);

        $model->is_active = ! $model->is_active;
        $model->save();

        AuditLogger::log($model->is_active ? 'barber.activated' : 'barber.deactivated', 'barbers', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->full_name,
            'is_active' => $model->is_active,
        ]);

        $url = $this->tenantRoute('app.barbers.index');
        $query = array_filter(
            $request->only(['q', 'status', 'per_page', 'page']),
            fn ($value): bool => $value !== null && $value !== '',
        );

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect($url)
            ->with('success', $model->is_active ? 'Barbero activado.' : 'Barbero desactivado.');
    }

    public function destroy(string $tenantSlug, string $barber): RedirectResponse
    {
        if (! $this->barbersTableReady()) {
            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findBarber($barber);
        $this->authorize('delete', $model);

        try {
            $model->delete();
        } catch (QueryException $exception) {
            report($exception);
            AuditLogger::log('barber.delete_blocked', 'barbers', 'blocked', auditable: $model, context: [
                'public_id' => $model->public_id,
                'name' => $model->full_name,
                'reason' => 'related_records',
            ]);

            return redirect($this->tenantRoute('app.barbers.index'))
                ->with('error', 'No se puede eliminar el barbero porque tiene registros asociados.');
        }

        AuditLogger::log('barber.deleted', 'barbers', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->full_name,
        ]);

        return redirect($this->tenantRoute('app.barbers.index'))
            ->with('success', 'Barbero eliminado.');
    }

    private function unavailable(Request $request): Response|RedirectResponse
    {
        $message = 'El módulo de barberos no está disponible hasta aplicar la migración correspondiente.';

        if ($request->header('X-Inertia')) {
            return Inertia::render('App/Barbers/Index', [
                'barbers' => [
                    'data' => [],
                    'current_page' => 1,
                    'from' => null,
                    'last_page' => 1,
                    'per_page' => 15,
                    'to' => null,
                    'total' => 0,
                ],
                'filters' => [
                    'q' => trim((string) $request->query('q', '')),
                    'status' => in_array((string) $request->query('status', ''), ['active', 'inactive'], true)
                        ? (string) $request->query('status', '')
                        : '',
                    'per_page' => 15,
                ],
                'summary' => [
                    'total' => 0,
                    'active' => 0,
                    'inactive' => 0,
                ],
                'available' => false,
            ])->with('error', $message);
        }

        return redirect($this->tenantRoute('app.dashboard'))->with('error', $message);
    }

    private function barbersTableReady(): bool
    {
        try {
            return Schema::hasTable('barbers');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    private function pivotTableReady(): bool
    {
        try {
            return Schema::hasTable('barber_services');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    /** @return array<string, int> */
    private function summary(): array
    {
        return [
            'total' => Barber::query()->count(),
            'active' => Barber::query()->where('is_active', true)->count(),
            'inactive' => Barber::query()->where('is_active', false)->count(),
        ];
    }

    /** @return array<int, array{id: int, name: string, email: string}> */
    private function memberOptions(?Barber $current = null): array
    {
        $tenantId = app(TenantContext::class)->tenantId();

        $memberships = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->with('user:id,name,email')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $assignedUserIds = Barber::query()
            ->whereNotNull('user_id')
            ->when($current !== null, fn ($query) => $query->where('id', '!=', $current->id))
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $memberships
            ->filter(fn (TenantMembership $membership) => $membership->user !== null)
            ->reject(fn (TenantMembership $membership) => in_array((int) $membership->user_id, $assignedUserIds, true))
            ->map(fn (TenantMembership $membership): array => [
                'id' => (int) $membership->user_id,
                'name' => (string) $membership->user->name,
                'email' => (string) $membership->user->email,
            ])
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->all();
    }

    private function findBarber(string $publicId): Barber
    {
        return Barber::query()->with('user')->where('public_id', $publicId)->firstOrFail();
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $data['first_name'] = trim((string) ($data['first_name'] ?? ''));
        $data['last_name'] = trim((string) ($data['last_name'] ?? ''));
        $data['email'] = filled($data['email'] ?? null) ? trim((string) $data['email']) : null;
        $data['phone'] = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;
        $data['avatar_path'] = filled($data['avatar_path'] ?? null) ? trim((string) $data['avatar_path']) : null;

        if (! array_key_exists('user_id', $data) || $data['user_id'] === '') {
            $data['user_id'] = null;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function payload(Barber $barber): array
    {
        return [
            'public_id' => $barber->public_id,
            'first_name' => $barber->first_name,
            'last_name' => $barber->last_name,
            'full_name' => $barber->full_name,
            'email' => $barber->email,
            'phone' => $barber->phone,
            'avatar_path' => $barber->avatar_path,
            'is_active' => $barber->is_active,
            'user_id' => $barber->user_id,
            'user' => $barber->user === null ? null : [
                'id' => $barber->user->id,
                'name' => $barber->user->name,
                'email' => $barber->user->email,
            ],
            'created_at' => $barber->created_at?->toIso8601String(),
            'updated_at' => $barber->updated_at?->toIso8601String(),
        ];
    }
}
