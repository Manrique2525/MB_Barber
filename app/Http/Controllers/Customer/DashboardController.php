<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\Tenant;
use App\Services\Loyalty\CustomerLoyaltyReadService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = Auth::guard('customer')->user();
        $query = Customer::query()
            ->withoutGlobalScope('tenant')
            ->with('tenant')
            ->whereHas('tenant', fn ($query) => $query->where('is_active', true))
            ->where('user_id', $user->id)
            ->where('is_active', true);

        if (Schema::hasColumn('customers', 'merged_into_customer_id')) {
            $query->whereNull('merged_into_customer_id');
        }

        $profiles = $query->orderBy('last_name')->orderBy('first_name')->get()->map(function (Customer $customer): array {
            return [
                'tenant' => [
                    'name' => $customer->tenant->name,
                    'slug' => $customer->tenant->slug,
                ],
                'customer_public_id' => $customer->public_id,
                'full_name' => $customer->full_name,
                'has_loyalty_card' => Schema::hasTable('loyalty_cards')
                    && LoyaltyCard::query()
                        ->withoutGlobalScope('tenant')
                        ->where('customer_id', $customer->id)
                        ->where('tenant_id', $customer->tenant_id)
                        ->exists(),
            ];
        })->all();

        return Inertia::render('Customer/Dashboard', [
            'profiles' => $profiles,
            'accountNotice' => 'El acceso global usa la identidad existente. Cada barbería conserva su perfil y sus datos de forma aislada.',
        ]);
    }

    public function shop(string $tenantSlug, Request $request): Response
    {
        $tenant = Tenant::query()->where('slug', $tenantSlug)->where('is_active', true)->firstOrFail();
        $user = Auth::guard('customer')->user();

        $query = Customer::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->where('is_active', true);

        if (Schema::hasColumn('customers', 'merged_into_customer_id')) {
            $query->whereNull('merged_into_customer_id');
        }

        $customer = $query->firstOrFail();

        app(TenantContext::class)->setTenant($tenant);

        $card = Schema::hasTable('loyalty_cards')
            ? LoyaltyCard::query()
                ->withoutGlobalScope('tenant')
                ->where('customer_id', $customer->id)
                ->where('tenant_id', $customer->tenant_id)
                ->first()
            : null;

        $page = max(1, min($request->integer('page', 1), 10000));
        $loyalty = app(CustomerLoyaltyReadService::class)->read($customer, $tenant, $page)->toArray();

        return Inertia::render('Customer/Shop', [
            'tenant' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'profile' => [
                'full_name' => $customer->full_name,
                'email' => $customer->email,
                'created_at' => $customer->created_at?->toDateString(),
            ],
            'card' => $card === null ? null : [
                'token_hint' => $card->token_hint,
                'issued_at' => $card->issued_at?->toDayDateTimeString(),
            ],
            'loyaltyNotice' => 'La tarjeta es única por barbería. Los saldos se muestran solo para consulta.',
            'loyalty' => $loyalty,
        ]);
    }
}
