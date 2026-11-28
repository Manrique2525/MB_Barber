<?php

namespace App\Http\Requests\App;

use App\Models\Customer;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->customer();

        if ($customer === null) {
            abort(404);
        }

        return $this->user()->can('view', $customer);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();

        return [
            'branch' => [
                'sometimes',
                'nullable',
                'string',
                'max:64',
                Rule::exists('branches', 'public_id')->where('tenant_id', $tenantId),
            ],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'services_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'events_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'loyalty_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    private function customer(): ?Customer
    {
        $value = $this->route('customer');

        if ($value instanceof Customer) {
            return $value;
        }

        return is_string($value)
            ? Customer::query()->where('public_id', $value)->first()
            : null;
    }
}
