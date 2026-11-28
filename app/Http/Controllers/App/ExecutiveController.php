<?php

namespace App\Http\Controllers\App;

use App\Exceptions\ExecutiveReportExportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\ExecutiveReportExportRequest;
use App\Http\Requests\App\ExecutiveReportRequest;
use App\Models\Tenant;
use App\Services\Executive\ExecutiveDashboardService;
use App\Services\Executive\ExecutiveReportExportService;
use App\Services\Executive\ExecutiveReportService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExecutiveController extends Controller
{
    public function __construct(
        private readonly ExecutiveDashboardService $dashboardService,
        private readonly ExecutiveReportService $reportService,
        private readonly ExecutiveReportExportService $exportService,
    ) {}

    public function dashboard(ExecutiveReportRequest $request, string $tenantSlug): Response
    {
        return Inertia::render('App/Executive/Dashboard', $this->dashboardService->index(
            $this->tenant(),
            $request->validated(),
        ));
    }

    public function reports(ExecutiveReportRequest $request, string $tenantSlug): Response
    {
        return Inertia::render('App/Executive/Reports', $this->reportService->report(
            $this->tenant(),
            $request->validated(),
        ));
    }

    public function export(ExecutiveReportExportRequest $request, string $tenantSlug): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $filters = $request->validated();
        $tenant = $this->tenant();

        try {
            return $filters['format'] === 'csv'
                ? $this->exportService->csv($tenant, $filters)
                : $this->exportService->xlsx($tenant, $filters);
        } catch (ExecutiveReportExportException $exception) {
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
