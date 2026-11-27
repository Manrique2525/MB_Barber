<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\BranchRequest;
use App\Models\Branch;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class BranchController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TenantTimezoneResolver $timezoneResolver,
    ) {}

    public function index(): Response
    {
        $this->authorize('viewAny', Branch::class);

        $branches = Branch::query()
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $branches->through(fn (Branch $branch): array => $this->payload($branch));

        return Inertia::render('App/Branches/Index', [
            'branches' => $branches,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Branch::class);

        return Inertia::render('App/Branches/Create', [
            'organization' => $this->organizationPayload(),
        ]);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $branch = Branch::query()->create($data);
        AuditLogger::log('branch.created', 'branches', 'success', auditable: $branch, context: [
            'public_id' => $branch->public_id,
            'name' => $branch->name,
            'timezone' => $branch->timezone,
        ]);

        return redirect($this->tenantRoute('app.branches.index'))
            ->with('success', 'Sucursal creada.');
    }

    public function edit(string $tenantSlug, string $branch): Response
    {
        $model = $this->findBranch($branch);
        $this->authorize('update', $model);

        return Inertia::render('App/Branches/Edit', [
            'branch' => $this->payload($model),
            'organization' => $this->organizationPayload(),
        ]);
    }

    public function update(BranchRequest $request, string $tenantSlug, string $branch): RedirectResponse
    {
        $model = $this->findBranch($branch);
        $this->authorize('update', $model);

        $data = $request->validated();

        if ($request->exists('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $timezoneBefore = $model->timezone;

        $model->update($data);
        AuditLogger::log('branch.updated', 'branches', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->name,
            'timezone_before' => $timezoneBefore,
            'timezone_after' => $model->timezone,
        ]);

        return redirect($this->tenantRoute('app.branches.index'))
            ->with('success', 'Sucursal actualizada.');
    }

    public function destroy(string $tenantSlug, string $branch): RedirectResponse
    {
        $model = $this->findBranch($branch);
        $this->authorize('delete', $model);

        AuditLogger::log('branch.deleted', 'branches', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'name' => $model->name,
        ]);

        $model->delete();

        return redirect($this->tenantRoute('app.branches.index'))
            ->with('success', 'Sucursal eliminada.');
    }

    private function findBranch(string $publicId): Branch
    {
        return Branch::query()->where('public_id', $publicId)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(Branch $branch): array
    {
        $organization = $this->organizationPayload();
        $timezone = $this->timezoneSummary($branch, $organization['timezone']);

        return [
            'public_id' => $branch->public_id,
            'name' => $branch->name,
            'address' => $branch->address,
            'phone' => $branch->phone,
            'organization' => $organization,
            'timezone' => $branch->timezone,
            'timezone_effective' => $timezone['effective'],
            'timezone_origin' => $timezone['origin'],
            'timezone_origin_label' => $timezone['origin_label'],
            'timezone_status' => $timezone['status'],
            'timezone_message' => $timezone['message'],
            'is_active' => $branch->is_active,
            'created_at' => $branch->created_at?->toDateString(),
        ];
    }

    private function organizationPayload(): array
    {
        $tenant = $this->tenantContext->tenant();

        return [
            'name' => $tenant === null ? null : (string) $tenant->name,
            'timezone' => $tenant === null || $tenant->timezone === null
                ? null
                : trim((string) $tenant->timezone),
        ];
    }

    private function timezoneSummary(Branch $branch, ?string $tenantTimezone): array
    {
        $ownTimezone = $branch->timezone === null ? null : trim((string) $branch->timezone);

        if ($ownTimezone !== null && $ownTimezone !== '') {
            return $this->resolveTimezone($ownTimezone, 'own', 'Propia',
                'La zona horaria propia de la sucursal no es válida. Corrígela para usarla como efectiva.');
        }

        if ($tenantTimezone === null || $tenantTimezone === '') {
            return [
                'effective' => null,
                'origin' => 'unavailable',
                'origin_label' => 'Sin zona',
                'status' => 'unavailable',
                'message' => 'La sucursal no tiene zona propia y la organización no tiene una zona horaria válida.',
            ];
        }

        return $this->resolveTimezone($tenantTimezone, 'inherited', 'Heredada',
            'La sucursal no tiene zona propia y la zona horaria de la organización no es válida.');
    }

    private function resolveTimezone(
        string $timezone,
        string $origin,
        string $originLabel,
        string $invalidMessage,
    ): array {
        try {
            return [
                'effective' => $this->timezoneResolver->assertValidIanaTimezone($timezone),
                'origin' => $origin,
                'origin_label' => $originLabel,
                'status' => 'valid',
                'message' => null,
            ];
        } catch (InvalidArgumentException) {
            return [
                'effective' => null,
                'origin' => $origin,
                'origin_label' => $originLabel,
                'status' => 'invalid',
                'message' => $invalidMessage,
            ];
        }
    }
}
