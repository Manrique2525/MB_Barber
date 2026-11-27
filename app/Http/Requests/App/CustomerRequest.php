<?php

namespace App\Http\Requests\App;

use App\Models\Customer;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->customer();

        if ($this->route('customer') !== null && $customer === null) {
            abort(404);
        }

        return $customer === null
            ? $this->user()->can('create', Customer::class)
            : $this->user()->can('update', $customer);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('user_id') === '') {
            $this->merge(['user_id' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();
        $customer = $this->customer();

        $userRules = [
            'nullable',
            'integer',
            'exists:users,id',
        ];

        if ($this->filled('user_id')) {
            $userRules[] = Rule::unique('customers', 'user_id')
                ->where('tenant_id', $tenantId)
                ->ignore($customer?->id);
        }

        return [
            'first_name' => ['required', 'string', 'min:1', 'max:80'],
            'last_name' => ['required', 'string', 'min:1', 'max:80'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'user_id' => $userRules,
            'is_active' => ['sometimes', 'boolean'],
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
