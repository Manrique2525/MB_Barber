<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\CommissionRuleIndexRequest;
use App\Http\Requests\App\CommissionRuleRequest;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\CommissionRule;
use App\Models\Service;
use App\Support\AuditLogger;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CommissionRuleController extends Controller
{
    public function index(CommissionRuleIndexRequest $request): Response|RedirectResponse
    {
        $this->authorize('viewAny', CommissionRule::class);

        if (! $this->tableReady()) {
            return $this->unavailable($request);
        }

        try {
            $filters = $request->validated();

            $rules = CommissionRule::query()
                ->with(['barber', 'service'])
                ->when($filters['q'] !== '', function ($query) use ($filters): void {
                    $search = addcslashes($filters['q'], '%_\\');

                    $query->where(function ($query) use ($search): void {
                        $query
                            ->whereHas('barber', function ($barbers) use ($search): void {
                                $barbers->where('first_name', 'like', '%'.$search.'%')
                                    ->orWhere('last_name', 'like', '%'.$search.'%')
                                    ->orWhere('email', 'like', '%'.$search.'%');
                            })
                            ->orWhereHas('service', function ($services) use ($search): void {
                                $services->where('name', 'like', '%'.$search.'%');
                            });
                    });
                })
                ->when($filters['status'] === 'active', fn ($query) => $query->where('is_active', true))
                ->when($filters['status'] === 'inactive', fn ($query) => $query->where('is_active', false))
                ->when($filters['type'] !== '', fn ($query) => $query->where('target_type', $filters['type']))
                ->orderBy('target_type')
                ->orderByDesc('created_at')
                ->paginate($filters['per_page'])
                ->withQueryString();

            $context = app(TenantContext::class);
            $scale = $context->tenant()->currency_scale;
            $currency = $context->tenant()->currency_code;

            $rules->through(fn (CommissionRule $rule): array => $this->payload($rule, $scale, $currency));

            return Inertia::render('App/Commissions/Index', [
                'rules' => $rules,
                'filters' => [
                    'q' => $filters['q'],
                    'status' => $filters['status'],
                    'type' => $filters['type'],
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
        $this->authorize('create', CommissionRule::class);

        if (! $this->tableReady()) {
            return $this->unavailable($request);
        }

        return Inertia::render('App/Commissions/Create', [
            'options' => $this->options(),
        ]);
    }

    public function store(CommissionRuleRequest $request, TenantContext $context): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.commissions.index'))
                ->with('error', 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $data = $this->normalize($request, $context->tenant()->currency_scale);

        $rule = CommissionRule::query()->create($data);
        AuditLogger::log('commission_rule.created', 'commissions', 'success', auditable: $rule, context: $this->auditContext($rule));

        return redirect($this->tenantRoute('app.commissions.index'))
            ->with('success', 'Regla de comisión creada.');
    }

    public function show(Request $request, string $tenantSlug, string $commission): Response|RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.commissions.index'))
                ->with('error', 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $rule = $this->findRule($commission);
        $this->authorize('view', $rule);

        $context = app(TenantContext::class);

        return Inertia::render('App/Commissions/Show', [
            'rule' => $this->payload($rule, $context->tenant()->currency_scale, $context->tenant()->currency_code),
            'history' => $this->history($rule),
            'can_update' => $request->user()->can('update', $rule),
        ]);
    }

    public function edit(Request $request, string $tenantSlug, string $commission): Response|RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.commissions.index'))
                ->with('error', 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $rule = $this->findRule($commission);
        $this->authorize('update', $rule);

        $context = app(TenantContext::class);

        return Inertia::render('App/Commissions/Edit', [
            'rule' => $this->payload($rule, $context->tenant()->currency_scale, $context->tenant()->currency_code),
            'options' => $this->options(),
        ]);
    }

    public function update(
        CommissionRuleRequest $request,
        string $tenantSlug,
        string $commission,
        TenantContext $context,
    ): RedirectResponse {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.commissions.index'))
                ->with('error', 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $rule = $this->findRule($commission);
        $this->authorize('update', $rule);

        $before = $this->auditContext($rule);
        $rule->update($this->normalize($request, $context->tenant()->currency_scale));

        AuditLogger::log('commission_rule.updated', 'commissions', 'success', auditable: $rule, context: [
            'public_id' => $rule->public_id,
            'before' => $before,
            'after' => $this->auditContext($rule->refresh()),
        ]);

        return redirect($this->tenantRoute('app.commissions.index'))
            ->with('success', 'Regla de comisión actualizada.');
    }

    public function toggle(Request $request, string $tenantSlug, string $commission): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.commissions.index'))
                ->with('error', 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $rule = $this->findRule($commission);
        $this->authorize('toggle', $rule);

        $isActive = ! $rule->is_active;
        $rule->update(['is_active' => $isActive]);

        AuditLogger::log(
            $isActive ? 'commission_rule.activated' : 'commission_rule.deactivated',
            'commissions',
            'success',
            auditable: $rule,
            context: [
                'public_id' => $rule->public_id,
                'target' => $this->targetLabel($rule),
                'is_active' => $isActive,
            ],
        );

        $url = $this->tenantRoute('app.commissions.index');
        $query = array_filter(
            $request->only(['q', 'status', 'type', 'per_page', 'page']),
            fn ($value): bool => $value !== null && $value !== '',
        );

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return redirect($url)
            ->with('success', $isActive ? 'Regla activada.' : 'Regla desactivada.');
    }

    public function destroy(string $tenantSlug, string $commission): RedirectResponse
    {
        if (! $this->tableReady()) {
            return redirect($this->tenantRoute('app.commissions.index'))
                ->with('error', 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.');
        }

        $rule = $this->findRule($commission);
        $this->authorize('delete', $rule);

        AuditLogger::log('commission_rule.deleted', 'commissions', 'success', auditable: $rule, context: $this->auditContext($rule));

        $rule->delete();

        return redirect($this->tenantRoute('app.commissions.index'))
            ->with('success', 'Regla de comisión eliminada.');
    }

    private function findRule(string $publicId): CommissionRule
    {
        return CommissionRule::query()->with(['barber', 'service'])->where('public_id', $publicId)->firstOrFail();
    }

    private function normalize(CommissionRuleRequest $request, int $scale): array
    {
        $data = $request->validated();
        $values = [
            'target_type' => $data['target_type'],
            'calculation_type' => $data['calculation_type'],
            'barber_id' => null,
            'service_id' => null,
            'fixed_amount_minor' => null,
            'rate_bps' => null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($data['target_type'] === 'barber') {
            $values['barber_id'] = Barber::query()->where('public_id', $data['barber_id'])->firstOrFail()->id;
        } else {
            $values['service_id'] = Service::query()->where('public_id', $data['service_id'])->firstOrFail()->id;
        }

        if ($data['calculation_type'] === 'fixed') {
            $values['fixed_amount_minor'] = Money::toMinor($data['fixed_amount'], $scale);
        } else {
            $values['rate_bps'] = (int) $data['rate_bps'];
        }

        return $values;
    }

    private function payload(CommissionRule $rule, int $scale, string $currency): array
    {
        $barber = $rule->barber;
        $service = $rule->service;

        return [
            'public_id' => $rule->public_id,
            'target_type' => $rule->target_type,
            'target_label' => $this->targetLabel($rule),
            'calculation_type' => $rule->calculation_type,
            'rate_bps' => $rule->calculation_type === 'percentage' ? (int) $rule->rate_bps : null,
            'value' => $rule->calculation_type === 'fixed' ? Money::decimal((int) $rule->fixed_amount_minor, $scale) : null,
            'value_display' => $this->valueDisplay($rule, $scale, $currency),
            'barber' => $barber === null ? null : [
                'public_id' => $barber->public_id,
                'full_name' => $barber->full_name,
                'is_active' => $barber->is_active,
            ],
            'service' => $service === null ? null : [
                'public_id' => $service->public_id,
                'name' => $service->name,
                'is_active' => $service->is_active,
            ],
            'is_active' => $rule->is_active,
            'created_at' => $rule->created_at?->toIso8601String(),
            'updated_at' => $rule->updated_at?->toIso8601String(),
        ];
    }

    private function options(): array
    {
        $barbers = Barber::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (Barber $barber): array => [
                'public_id' => $barber->public_id,
                'label' => $barber->full_name,
                'is_active' => $barber->is_active,
            ])
            ->all();

        $services = Service::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'public_id' => $service->public_id,
                'label' => $service->name,
                'is_active' => $service->is_active,
            ])
            ->all();

        return ['barbers' => $barbers, 'services' => $services];
    }

    private function summary(): array
    {
        return [
            'total' => CommissionRule::query()->count(),
            'active' => CommissionRule::query()->where('is_active', true)->count(),
            'inactive' => CommissionRule::query()->where('is_active', false)->count(),
        ];
    }

    private function targetLabel(CommissionRule $rule): string
    {
        if ($rule->barber !== null) {
            return $rule->barber->full_name;
        }

        if ($rule->service !== null) {
            return $rule->service->name;
        }

        return 'Recurso no disponible';
    }

    private function valueDisplay(CommissionRule $rule, int $scale, string $currency): string
    {
        if ($rule->calculation_type === 'fixed') {
            return Money::format((int) $rule->fixed_amount_minor, $currency, $scale);
        }

        $bps = (int) $rule->rate_bps;

        return sprintf('%d.%02d%%', intdiv($bps, 100), $bps % 100);
    }

    private function auditContext(CommissionRule $rule): array
    {
        $tenant = app(TenantContext::class)->tenant();

        return [
            'public_id' => $rule->public_id,
            'target_type' => $rule->target_type,
            'target' => $this->targetLabel($rule),
            'calculation_type' => $rule->calculation_type,
            'value' => $this->valueDisplay($rule, $tenant->currency_scale, $tenant->currency_code),
            'is_active' => $rule->is_active,
        ];
    }

    private function history(CommissionRule $rule): array
    {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return [];
            }

            return AuditLog::query()
                ->with('user:id,name')
                ->where('tenant_id', app(TenantContext::class)->tenantId())
                ->where('module', 'commissions')
                ->where('auditable_type', $rule->getMorphClass())
                ->where('auditable_id', (string) $rule->getKey())
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'action' => $log->action,
                    'action_label' => match ($log->action) {
                        'commission_rule.created' => 'Regla creada',
                        'commission_rule.updated' => 'Regla actualizada',
                        'commission_rule.activated' => 'Regla activada',
                        'commission_rule.deactivated' => 'Regla desactivada',
                        'commission_rule.deleted' => 'Regla eliminada',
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
        $message = 'El módulo de comisiones no está disponible hasta aplicar la migración correspondiente.';

        if ($request->header('X-Inertia')) {
            return Inertia::render('App/Commissions/Index', [
                'rules' => [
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
                    'type' => in_array((string) $request->query('type', ''), ['barber', 'service'], true)
                        ? (string) $request->query('type', '')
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

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('commission_rules');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
