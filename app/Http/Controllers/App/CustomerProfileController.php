<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\CustomerProfileRequest;
use App\Models\Customer;
use App\Services\Customers\CustomerProfileService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

class CustomerProfileController extends Controller
{
    public function show(
        CustomerProfileRequest $request,
        CustomerProfileService $service,
        string $tenantSlug,
        string $customer,
    ): Response {
        $model = Customer::query()->where('public_id', $customer)->firstOrFail();
        $this->authorize('view', $model);

        $context = app(TenantContext::class);
        $tenant = $context->tenant();

        if ($tenant === null || (int) $model->tenant_id !== (int) $tenant->id) {
            abort(404);
        }

        AuditLogger::log('customer.profile.viewed', 'customers', auditable: $model, context: [
            'public_id' => $model->public_id,
        ]);

        return Inertia::render('App/Customers/Profile', [
            'profile' => $service->profile(
                $model,
                $tenant,
                $request->validated(),
                $context->hasPermission('audit.view'),
                $request->url(),
            ),
        ]);
    }
}
