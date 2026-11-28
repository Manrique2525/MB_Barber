<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\LoyaltyAnalyticsRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\Loyalty\LoyaltyAnalyticsReadService;
use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

final class LoyaltyAnalyticsController extends Controller
{
    public function __construct(private readonly LoyaltyAnalyticsReadService $service) {}

    public function index(LoyaltyAnalyticsRequest $request, string $tenantSlug): Response
    {
        $this->authorize('viewAny', AuditLog::class);
        $this->authorize('viewAny', Customer::class);

        return Inertia::render('App/LoyaltyAnalytics/Index', $this->service->index(
            $this->tenant(),
            $request->validated(),
        ));
    }

    private function tenant(): Tenant
    {
        $tenant = app(TenantContext::class)->tenant();

        if ($tenant === null) {
            abort(404);
        }

        return $tenant;
    }
}
