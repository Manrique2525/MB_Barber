<?php

namespace App\Http\Controllers\App;

use App\Exceptions\LoyaltyAnalyticsExportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\LoyaltyAnalyticsExportRequest;
use App\Http\Requests\App\LoyaltyAnalyticsRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\Loyalty\LoyaltyAnalyticsExportService;
use App\Services\Loyalty\LoyaltyAnalyticsReadService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LoyaltyAnalyticsController extends Controller
{
    public function __construct(
        private readonly LoyaltyAnalyticsReadService $service,
        private readonly LoyaltyAnalyticsExportService $exportService,
    ) {}

    public function index(LoyaltyAnalyticsRequest $request, string $tenantSlug): Response
    {
        $this->authorize('viewAny', AuditLog::class);
        $this->authorize('viewAny', Customer::class);

        return Inertia::render('App/LoyaltyAnalytics/Index', $this->service->index(
            $this->tenant(),
            $request->validated(),
        ));
    }

    public function export(LoyaltyAnalyticsExportRequest $request, string $tenantSlug): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $this->authorize('viewAny', AuditLog::class);
        $this->authorize('viewAny', Customer::class);

        $filters = $request->validated();
        $tenant = $this->tenant();

        try {
            return $filters['format'] === 'csv'
                ? $this->exportService->csv($tenant, $filters)
                : $this->exportService->xlsx($tenant, $filters);
        } catch (LoyaltyAnalyticsExportException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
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
