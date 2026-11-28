<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\CustomerRequest;
use App\Models\Customer;
use App\Support\AuditLogger;
use App\Support\CustomerDuplicateDetector;
use App\Support\EmailNormalizer;
use App\Support\PhoneNormalizer;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Customer::class);

        $search = trim((string) $request->query('q', ''));
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        $query = Customer::query()->with('user');

        if (Schema::hasColumn('customers', 'merged_into_customer_id')) {
            $query->whereNull('merged_into_customer_id');
        }

        $customers = $query
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($query) use ($escapedSearch): void {
                    $query
                        ->where('first_name', 'like', '%'.$escapedSearch.'%')
                        ->orWhere('last_name', 'like', '%'.$escapedSearch.'%')
                        ->orWhere('email_normalized', 'like', '%'.Str::lower($escapedSearch).'%')
                        ->orWhere('phone_e164', 'like', '%'.$escapedSearch.'%');
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        $customers->through(fn (Customer $customer): array => $this->payload($customer));

        return Inertia::render('App/Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'q' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Customer::class);

        return Inertia::render('App/Customers/Create');
    }

    public function store(CustomerRequest $request, CustomerDuplicateDetector $detector): RedirectResponse
    {
        $data = $this->normalize($request->validated());
        $data['is_active'] = $request->boolean('is_active', true);

        $customer = Customer::query()->create($data);
        $this->flashDuplicates($request, $detector, $data, $customer->id);
        AuditLogger::log('customer.created', 'customers', 'success', auditable: $customer, context: [
            'public_id' => $customer->public_id,
        ]);

        return redirect($this->tenantRoute('app.customers.index'))
            ->with('success', 'Cliente creado.');
    }

    public function edit(string $tenantSlug, string $customer): Response
    {
        $model = $this->findCustomer($customer);
        $this->authorize('update', $model);

        return Inertia::render('App/Customers/Edit', [
            'customer' => $this->payload($model),
        ]);
    }

    public function update(
        CustomerRequest $request,
        CustomerDuplicateDetector $detector,
        string $tenantSlug,
        string $customer,
    ): RedirectResponse {
        $model = $this->findCustomer($customer);
        $this->authorize('update', $model);

        $data = $this->normalize($request->validated());

        if ($request->exists('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $model->update($data);
        $this->flashDuplicates($request, $detector, $data, $model->id);
        AuditLogger::log('customer.updated', 'customers', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
        ]);

        return redirect($this->tenantRoute('app.customers.index'))
            ->with('success', 'Cliente actualizado.');
    }

    public function destroy(string $tenantSlug, string $customer): RedirectResponse
    {
        $model = $this->findCustomer($customer);
        $this->authorize('delete', $model);

        try {
            $model->delete();
        } catch (QueryException $exception) {
            report($exception);
            AuditLogger::log('customer.delete_blocked', 'customers', 'blocked', auditable: $model, context: [
                'public_id' => $model->public_id,
                'reason' => 'related_records',
            ]);

            return redirect($this->tenantRoute('app.customers.index'))
                ->with('error', 'No se puede eliminar el cliente porque tiene registros asociados.');
        }

        AuditLogger::log('customer.deleted', 'customers', 'success', auditable: $model, context: [
            'public_id' => $model->public_id,
        ]);

        return redirect($this->tenantRoute('app.customers.index'))
            ->with('success', 'Cliente eliminado.');
    }

    private function findCustomer(string $publicId): Customer
    {
        return Customer::query()->where('public_id', $publicId)->firstOrFail();
    }

    private function flashDuplicates(
        Request $request,
        CustomerDuplicateDetector $detector,
        array $data,
        int $customerId,
    ): void {
        $candidates = $detector->detect($data, $customerId);

        if ($candidates !== []) {
            $request->session()->flash('duplicate_candidates', $candidates);
        }
    }

    /** @param array<string, mixed> $data */
    private function normalize(array $data): array
    {
        $email = filled($data['email'] ?? null) ? trim((string) $data['email']) : null;
        $phone = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;

        $data['email'] = $email;
        $data['email_normalized'] = EmailNormalizer::normalizeOrNull($email);
        $data['phone'] = $phone;
        $data['phone_e164'] = PhoneNormalizer::toE164($phone);
        $data['notes'] = filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null;

        return $data;
    }

    /** @return array<string, mixed> */
    private function payload(Customer $customer): array
    {
        return [
            'public_id' => $customer->public_id,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'full_name' => $customer->full_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'user_id' => $customer->user_id,
            'user' => $customer->user === null ? null : [
                'name' => $customer->user->name,
                'email' => $customer->user->email,
            ],
            'is_merged' => Schema::hasColumn('customers', 'merged_into_customer_id')
                && $customer->merged_into_customer_id !== null,
            'has_loyalty_card' => Schema::hasTable('loyalty_cards')
                && $customer->loyaltyCard()->exists(),
            'created_at' => $customer->created_at?->toDateString(),
        ];
    }
}
