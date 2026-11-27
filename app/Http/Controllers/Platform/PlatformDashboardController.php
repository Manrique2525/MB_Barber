<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformDashboardMetrics;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformDashboardController extends Controller
{
    public function __construct(
        private readonly PlatformContext $context,
        private readonly PlatformDashboardMetrics $metrics,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Platform/Dashboard', [
            'platform' => [
                'role' => $this->context->role,
                'permissions' => $this->context->permissions,
                'request_id' => $this->context->requestId,
            ],
            'metrics' => $this->metrics->summary(),
        ]);
    }
}
