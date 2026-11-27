<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\TenantSettingsRequest;
use App\Http\Requests\App\TenantTimezoneRequest;
use App\Models\TenantSlug;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use App\Support\TenantSlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TenantSettingsController extends Controller
{
    public function edit(TenantContext $context): Response
    {
        $tenant = $context->tenant();
        $this->authorize('view', $tenant);

        $slugs = TenantSlug::query()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (TenantSlug $slug): array => [
                'slug' => $slug->slug,
                'state' => $slug->state,
                'retired_at' => $slug->retired_at?->toDateTimeString(),
                'created_at' => $slug->created_at?->toDateTimeString(),
            ])
            ->values();

        return Inertia::render('App/Tenant/Settings', [
            'settings' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'currency_code' => $tenant->currency_code,
                'currency_scale' => $tenant->currency_scale,
                'timezone' => $tenant->timezone === null
                    ? null
                    : trim((string) $tenant->timezone),
            ],
            'slugs' => $slugs,
        ]);
    }

    public function update(
        TenantSettingsRequest $request,
        TenantContext $context,
        TenantSlugService $slugs,
    ): RedirectResponse {
        $tenant = $context->tenant();
        $this->authorize('update', $tenant);

        $data = $request->validated();

        DB::transaction(function () use ($tenant, $data, $slugs): void {
            $tenant->name = $data['name'];
            $tenant->save();

            if ($data['slug'] !== $tenant->slug) {
                $slugs->registerCurrent($tenant, $data['slug']);
            }

            AuditLogger::log('tenant.settings.updated', 'tenant', 'success', auditable: $tenant, context: [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ]);
        });

        return redirect()
            ->route('app.settings.edit', ['tenantSlug' => $tenant->slug])
            ->with('success', 'Configuración del espacio actualizada.');
    }

    public function updateTimezone(
        TenantTimezoneRequest $request,
        TenantContext $context,
    ): RedirectResponse {
        $tenant = $context->tenant();
        $this->authorize('update', $tenant);

        $previousTimezone = $tenant->timezone;
        $nextTimezone = $request->validated()['timezone'];

        if ($previousTimezone === $nextTimezone) {
            return redirect()
                ->route('app.settings.edit', ['tenantSlug' => $tenant->slug])
                ->with('success', 'La zona horaria de la organización ya estaba actualizada.');
        }

        DB::transaction(function () use ($tenant, $previousTimezone, $nextTimezone): void {
            $tenant->timezone = $nextTimezone;
            $tenant->save();

            AuditLogger::log('tenant.settings.updated', 'tenant', 'success', auditable: $tenant, context: [
                'tenant' => [
                    'id' => $tenant->id,
                    'name' => (string) $tenant->name,
                    'slug' => (string) $tenant->slug,
                ],
                'timezone' => [
                    'previous' => $previousTimezone,
                    'current' => $nextTimezone,
                ],
                'changed_fields' => ['timezone'],
            ]);
        });

        return redirect()
            ->route('app.settings.edit', ['tenantSlug' => $tenant->slug])
            ->with('success', 'Zona horaria de la organización actualizada.');
    }
}
