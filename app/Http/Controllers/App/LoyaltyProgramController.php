<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\LoyaltyProgramIndexRequest;
use App\Http\Requests\App\LoyaltyProgramRequest;
use App\Models\AuditLog;
use App\Models\LoyaltyProgram;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LoyaltyProgramController extends Controller
{
    public function index(LoyaltyProgramIndexRequest $request): Response|RedirectResponse
    {
        $this->authorize('viewAny', LoyaltyProgram::class);

        if (! $this->tableReady()) {
            return $this->unavailable($request);
        }

        $filters = $request->validated();

        $programs = LoyaltyProgram::query()
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $search = addcslashes($filters['q'], '%_\\');

                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate($filters['per_page'])
            ->withQueryString();

        $programs->through(fn (LoyaltyProgram $program): array => $this->payload($program));

        return Inertia::render('App/LoyaltyPrograms/Index', [
            'programs' => $programs,
            'filters' => $filters,
            'summary' => $this->summary(),
            'available' => true,
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $this->authorize('create', LoyaltyProgram::class);

        if (! $this->tableReady()) {
            return $this->unavailable($request);
        }

        return Inertia::render('App/LoyaltyPrograms/Create');
    }

    public function store(LoyaltyProgramRequest $request): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.loyalty-programs.index'))
                ->with('error', 'El módulo de programas no está disponible hasta aplicar la migración correspondiente.');
        }

        $program = LoyaltyProgram::query()->create($request->validated());

        AuditLogger::log('loyalty_program.created', 'loyalty_programs', 'success', auditable: $program, context: $this->auditContext($program));

        return redirect($this->tenantRoute('app.loyalty-programs.index'))
            ->with('success', 'Programa creado. Las reglas de puntos siguen pendientes de decisión.');
    }

    public function show(Request $request, string $tenantSlug, string $program): Response|RedirectResponse
    {
        if (! $this->tableReady()) {
            return $this->unavailable($request);
        }

        $model = $this->findProgram($program);
        $this->authorize('view', $model);

        return Inertia::render('App/LoyaltyPrograms/Show', [
            'program' => $this->payload($model),
            'history' => $this->history($model),
            'can_update' => $request->user()->can('update', $model),
        ]);
    }

    public function edit(Request $request, string $tenantSlug, string $program): Response|RedirectResponse
    {
        if (! $this->tableReady()) {
            return $this->unavailable($request);
        }

        $model = $this->findProgram($program);
        $this->authorize('update', $model);

        return Inertia::render('App/LoyaltyPrograms/Edit', [
            'program' => $this->payload($model),
        ]);
    }

    public function update(LoyaltyProgramRequest $request, string $tenantSlug, string $program): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.loyalty-programs.index'))
                ->with('error', 'El módulo de programas no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findProgram($program);
        $this->authorize('update', $model);

        $before = $this->auditContext($model);
        $data = $request->validated();

        if (! $request->exists('is_active')) {
            unset($data['is_active']);
        }

        $model->update($data);

        AuditLogger::log('loyalty_program.updated', 'loyalty_programs', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
            'before' => $before,
            'after' => $this->auditContext($model->refresh()),
        ]);

        return redirect($this->tenantRoute('app.loyalty-programs.index'))
            ->with('success', 'Programa actualizado.');
    }

    public function toggle(Request $request, string $tenantSlug, string $program): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.loyalty-programs.index'))
                ->with('error', 'El módulo de programas no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findProgram($program);
        $this->authorize('toggle', $model);

        $model->is_active = ! $model->is_active;
        $model->save();

        AuditLogger::log(
            $model->is_active ? 'loyalty_program.activated' : 'loyalty_program.deactivated',
            'loyalty_programs',
            'success',
            auditable: $model,
            context: ['public_id' => $model->public_id, 'is_active' => $model->is_active],
        );

        $url = $this->tenantRoute('app.loyalty-programs.index');
        $query = array_filter(
            $request->only(['q', 'status', 'per_page', 'page']),
            fn ($value): bool => $value !== null && $value !== '',
        );

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect($url)
            ->with('success', $model->is_active ? 'Programa activado.' : 'Programa desactivado.');
    }

    public function destroy(string $tenantSlug, string $program): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.loyalty-programs.index'))
                ->with('error', 'El módulo de programas no está disponible hasta aplicar la migración correspondiente.');
        }

        $model = $this->findProgram($program);
        $this->authorize('delete', $model);

        if (Schema::hasTable('loyalty_accounts') && $model->accounts()->exists()) {
            AuditLogger::log('loyalty_program.delete_blocked', 'loyalty_programs', 'blocked', auditable: $model, context: [
                'public_id' => $model->public_id,
                'reason' => 'existing_accounts',
            ]);

            return redirect($this->tenantRoute('app.loyalty-programs.index'))
                ->with('error', 'No se puede eliminar un programa con cuentas asociadas.');
        }

        try {
            $model->delete();
        } catch (QueryException $exception) {
            report($exception);
            AuditLogger::log('loyalty_program.delete_blocked', 'loyalty_programs', 'blocked', auditable: $model, context: [
                'public_id' => $model->public_id,
                'reason' => 'related_records',
            ]);

            return redirect($this->tenantRoute('app.loyalty-programs.index'))
                ->with('error', 'No se puede eliminar el programa porque tiene registros asociados.');
        }

        AuditLogger::log('loyalty_program.deleted', 'loyalty_programs', 'success', auditable: $model, context: $this->auditContext($model));

        return redirect($this->tenantRoute('app.loyalty-programs.index'))
            ->with('success', 'Programa eliminado.');
    }

    private function findProgram(string $publicId): LoyaltyProgram
    {
        return LoyaltyProgram::query()->where('public_id', $publicId)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(LoyaltyProgram $program): array
    {
        $accountsReady = Schema::hasTable('loyalty_accounts');
        $cardsReady = $accountsReady && Schema::hasTable('loyalty_cards');
        $ledgerReady = $cardsReady && Schema::hasTable('loyalty_ledger_entries');

        return [
            'public_id' => $program->public_id,
            'name' => $program->name,
            'code' => $program->code,
            'description' => $program->description,
            'is_active' => $program->is_active,
            'accounts_count' => $accountsReady ? $program->accounts()->count() : 0,
            'cards_count' => $cardsReady ? $program->cards()->count() : 0,
            'ledger_entries_count' => $ledgerReady ? $program->ledgerEntries()->count() : 0,
            'created_at' => $program->created_at?->toDateString(),
            'updated_at' => $program->updated_at?->toDateString(),
        ];
    }

    /** @return array<string, int> */
    private function summary(): array
    {
        return [
            'total' => LoyaltyProgram::query()->count(),
            'active' => LoyaltyProgram::query()->where('is_active', true)->count(),
            'inactive' => LoyaltyProgram::query()->where('is_active', false)->count(),
            'with_accounts' => Schema::hasTable('loyalty_accounts')
                ? LoyaltyProgram::query()->whereHas('accounts')->count()
                : 0,
        ];
    }

    /** @return array<string, mixed> */
    private function auditContext(LoyaltyProgram $program): array
    {
        return [
            'public_id' => $program->public_id,
            'name' => $program->name,
            'code' => $program->code,
            'description' => $program->description,
            'is_active' => $program->is_active,
        ];
    }

    /** @return array<int, array<string, string|null>> */
    private function history(LoyaltyProgram $program): array
    {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return [];
            }

            return AuditLog::query()
                ->with('user:id,name')
                ->where('tenant_id', app(TenantContext::class)->tenantId())
                ->where('module', 'loyalty_programs')
                ->where('auditable_type', $program->getMorphClass())
                ->where('auditable_id', (string) $program->getKey())
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'action' => $log->action,
                    'action_label' => match ($log->action) {
                        'loyalty_program.created' => 'Programa creado',
                        'loyalty_program.updated' => 'Programa actualizado',
                        'loyalty_program.activated' => 'Programa activado',
                        'loyalty_program.deactivated' => 'Programa desactivado',
                        'loyalty_program.delete_blocked' => 'Eliminación bloqueada',
                        'loyalty_program.deleted' => 'Programa eliminado',
                        default => $log->action,
                    },
                    'result' => $log->result,
                    'user' => $log->user?->name,
                    'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
                ])
                ->all();
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }
    }

    private function unavailable(Request $request): Response|RedirectResponse
    {
        $message = 'El módulo de programas no está disponible hasta aplicar la migración correspondiente.';

        if ($request->header('X-Inertia')) {
            return Inertia::render('App/LoyaltyPrograms/Index', [
                'programs' => new LengthAwarePaginator([], 0, 15, 1),
                'filters' => [
                    'q' => trim((string) $request->query('q', '')),
                    'status' => 'all',
                    'per_page' => 15,
                ],
                'summary' => ['total' => 0, 'active' => 0, 'inactive' => 0, 'with_accounts' => 0],
                'available' => false,
            ])->with('error', $message);
        }

        return redirect($this->tenantRoute('app.dashboard'))->with('error', $message);
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('loyalty_programs');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
