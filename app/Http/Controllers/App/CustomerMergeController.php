<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\CustomerMergeRequest;
use App\Models\Customer;
use App\Services\Customers\CustomerMergeBlockedException;
use App\Services\Customers\CustomerMergeService;
use App\Support\CustomerDuplicateDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class CustomerMergeController extends Controller
{
    public function duplicates(Request $request, string $tenantSlug, string $customer, CustomerDuplicateDetector $detector): Response|RedirectResponse
    {
        $source = $this->findCustomer($customer);
        $this->authorize('view', $source);

        if (! Schema::hasColumn('customers', 'merged_into_customer_id')) {
            return redirect($this->tenantRoute('app.customers.index'))
                ->with('error', 'La fusión no está disponible hasta aplicar la migración correspondiente.');
        }

        $candidates = $detector->detect([
            'first_name' => $source->first_name,
            'last_name' => $source->last_name,
            'email_normalized' => $source->email_normalized,
            'phone_e164' => $source->phone_e164,
        ], $source->id);

        return Inertia::render('App/Customers/Duplicates', [
            'source' => [
                'public_id' => $source->public_id,
                'full_name' => $source->full_name,
            ],
            'candidates' => array_map(function (array $candidate): array {
                $model = Customer::query()->where('public_id', $candidate['public_id'])->firstOrFail();

                return [
                    ...$candidate,
                    'has_global_account' => $model->user_id !== null,
                    'has_loyalty_card' => Schema::hasTable('loyalty_cards')
                        && $model->loyaltyCard()->exists(),
                    'appointments_count' => Schema::hasTable('appointments')
                        ? DB::table('appointments')->where('customer_id', $model->id)->count()
                        : 0,
                ];
            }, $candidates),
            'canMerge' => $request->user()->can('delete', $source),
            'blockedNotice' => 'Los perfiles con cuentas globales distintas o dos tarjetas requieren decisiones pendientes.',
        ]);
    }

    public function merge(
        CustomerMergeRequest $request,
        CustomerMergeService $service,
        string $tenantSlug,
        string $customer,
    ): RedirectResponse {
        $source = $this->findCustomer($customer);
        $this->authorize('delete', $source);

        $data = $request->validated();
        $destination = Customer::query()
            ->where('public_id', $data['destination_public_id'])
            ->firstOrFail();

        $this->authorize('update', $destination);

        if ($destination->id === $source->id) {
            return redirect()->back()->with('error', 'El perfil destino debe ser distinto del origen.');
        }

        try {
            $canonical = $service->merge(
                $source,
                $destination,
                $data['reason'],
                $data['idempotency_key'] ?? null,
            );
        } catch (CustomerMergeBlockedException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect($this->tenantRoute('app.customers.index'))
            ->with('success', 'Duplicados fusionados. El perfil origen queda conservado como referencia.');
    }

    private function findCustomer(string $publicId): Customer
    {
        return Customer::query()->where('public_id', $publicId)->firstOrFail();
    }
}
