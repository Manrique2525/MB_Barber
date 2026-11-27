<?php

namespace App\Http\Requests\App;

use App\Models\LoyaltyCard;
use App\Support\AuditLogger;
use App\Support\LoyaltyCardValidationResult;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class ValidateLoyaltyCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('validate', LoyaltyCard::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['token' => $this->bodyToken()]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:52', 'regex:/^mbc_[A-Za-z0-9]{48}$/'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        AuditLogger::log('loyalty_card.validation_failed', 'loyalty', 'invalid', context: [
            'reason' => 'invalid_input',
        ]);

        throw new ValidationException(
            $validator,
            response()->json(LoyaltyCardValidationResult::invalid()),
        );
    }

    private function bodyToken(): ?string
    {
        $value = $this->getInputSource()->get('token');

        return is_string($value) ? trim($value) : null;
    }
}
