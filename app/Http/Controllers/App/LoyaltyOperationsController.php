<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\LoyaltyOperationsAccountRequest;
use App\Http\Requests\App\LoyaltyOperationsIndexRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\Tenant;
use App\Services\Loyalty\LoyaltyOperationsReadService;
use App\Support\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

final class LoyaltyOperationsController extends Controller
{
    public function __construct(private readonly LoyaltyOperationsReadService $service) {}

    public function index(LoyaltyOperationsIndexRequest $request, string $tenantSlug): Response
    {
        $this->authorizeRead();

        return Inertia::render('App/LoyaltyOperations/Index', $this->service->index(
            $this->tenant(),
            $request->validated(),
        ));
    }

    public function account(LoyaltyOperationsAccountRequest $request, string $tenantSlug, LoyaltyAccount $account): Response
    {
        $this->authorizeRead();

        if ($account->card === null || $account->card->customer === null) {
            abort(404);
        }

        $this->authorize('view', $account->card->customer);

        return Inertia::render('App/LoyaltyOperations/Show', $this->service->show(
            $this->tenant(),
            $account,
            $request->validated(),
        ));
    }

    private function authorizeRead(): void
    {
        $this->authorize('viewAny', AuditLog::class);
        $this->authorize('viewAny', Customer::class);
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
