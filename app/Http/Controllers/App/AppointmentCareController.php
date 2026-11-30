<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\AppointmentCareRequest;
use App\Models\Tenant;
use App\Services\Operations\AppointmentCareService;
use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentCareController extends Controller
{
    public function __construct(
        private readonly AppointmentCareService $careService,
    ) {}

    public function index(AppointmentCareRequest $request, string $tenantSlug): Response
    {
        $context = app(TenantContext::class);
        $tenant = $context->tenant();

        if (! $tenant instanceof Tenant) {
            abort(404);
        }

        return Inertia::render('App/AppointmentCare/Index', [
            'care' => $this->careService->index(
                $tenant,
                $request->validated(),
                $context,
            ),
        ]);
    }
}
