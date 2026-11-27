<?php

namespace App\Http\Requests\App;

use App\Models\Customer;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerMergeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $source = $this->source();

        if ($this->route('customer') !== null && $source === null) {
            abort(404);
        }

        return $source !== null && $this->user()->can('delete', $source);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();

        return [
            'destination_public_id' => [
                'required',
                'string',
                'max:26',
                Rule::exists('customers', 'public_id')->where('tenant_id', $tenantId),
            ],
            'reason' => ['required', 'string', 'min:4', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'destination_public_id.exists' => 'El perfil destino debe pertenecer a esta organización.',
            'reason.required' => 'Debes indicar el motivo de la fusión.',
        ];
    }

    private function source(): ?Customer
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
