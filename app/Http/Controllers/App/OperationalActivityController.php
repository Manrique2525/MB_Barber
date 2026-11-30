<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\OperationalActivityRequest;
use App\Models\Tenant;
use App\Services\Operations\OperationalActivityService;
use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

final class OperationalActivityController extends Controller
{
    public function __construct(
        private readonly OperationalActivityService $activityService,
    ) {}

    public function index(OperationalActivityRequest $request, string $tenantSlug): Response
    {
        $context = app(TenantContext::class);
        $tenant = $context->tenant();

        if (! $tenant instanceof Tenant) {
            abort(404);
        }

        return Inertia::render('App/Activity/Index', [
            'activity' => $this->activityService->index(
                $tenant,
                $request->validated(),
                $context,
            ),
        ]);
    }
}
