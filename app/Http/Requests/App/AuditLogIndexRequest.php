<?php

namespace App\Http\Requests\App;

use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;

class AuditLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', AuditLog::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'module' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'result' => ['nullable', 'string', 'max:30'],
            'user_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    public function tenantId(): ?int
    {
        return app(TenantContext::class)->tenantId();
    }

    /** @return array{module: ?string, action: ?string, result: ?string, user_id: ?int, date_from: ?string, date_to: ?string} */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'module' => filled($validated['module'] ?? null) ? (string) $validated['module'] : null,
            'action' => filled($validated['action'] ?? null) ? (string) $validated['action'] : null,
            'result' => filled($validated['result'] ?? null) ? (string) $validated['result'] : null,
            'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
            'date_from' => filled($validated['date_from'] ?? null) ? (string) $validated['date_from'] : null,
            'date_to' => filled($validated['date_to'] ?? null) ? (string) $validated['date_to'] : null,
        ];
    }
}
