<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\ValidateLoyaltyCardRequest;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Services\Loyalty\LoyaltyCardService;
use App\Support\AuditLogger;
use App\Support\LoyaltyCardValidationResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LoyaltyCardController extends Controller
{
    public function show(Request $request, string $tenantSlug, string $customer): Response
    {
        $model = $this->findCustomer($customer);
        $this->authorize('view', $model);

        if (! $this->tableReady()) {
            return $this->unavailable($request, $model, 'La tarjeta de lealtad no está disponible hasta aplicar la migración correspondiente.');
        }

        return $this->render($model, null);
    }

    public function store(Request $request, string $tenantSlug, string $customer, LoyaltyCardService $service): Response
    {
        $model = $this->findCustomer($customer);
        $this->authorize('manage', LoyaltyCard::class);

        if (! $this->tableReady()) {
            return $this->unavailable($request, $model, 'La tarjeta de lealtad no está disponible hasta aplicar la migración correspondiente.');
        }

        $result = $service->issue($model);

        return $this->render(
            $model,
            $result['token'],
            $result['token'] === null ? 'El cliente ya tiene una tarjeta activa.' : 'Tarjeta emitida. Copia el código ahora; no se mostrará de nuevo.',
        );
    }

    public function rotate(Request $request, string $tenantSlug, string $customer, LoyaltyCardService $service): Response
    {
        $model = $this->findCustomer($customer);
        $this->authorize('manage', LoyaltyCard::class);

        if (! $this->tableReady()) {
            return $this->unavailable($request, $model, 'La tarjeta de lealtad no está disponible hasta aplicar la migración correspondiente.');
        }

        $result = $service->rotate($model);

        return $this->render($model, $result['token'], 'Código rotado. El código anterior dejó de ser válido.');
    }

    public function validateToken(ValidateLoyaltyCardRequest $request, LoyaltyCardService $service): JsonResponse
    {
        if (! $this->tableReady()) {
            AuditLogger::log('loyalty_card.validation_failed', 'loyalty', 'unavailable', context: [
                'reason' => 'unavailable',
            ]);

            return response()->json(LoyaltyCardValidationResult::invalid(), 503);
        }

        $result = $service->lookup((string) $request->input('token'));

        if ($result === null) {
            AuditLogger::log('loyalty_card.validation_failed', 'loyalty', 'invalid', context: [
                'reason' => 'not_found',
            ]);

            return response()->json(LoyaltyCardValidationResult::invalid());
        }

        AuditLogger::log('loyalty_card.validated', 'loyalty', 'success');

        return response()->json(LoyaltyCardValidationResult::valid(
            $result['customer_name'],
            $result['card_status'],
        ));
    }

    private function findCustomer(string $publicId): Customer
    {
        return Customer::query()->where('public_id', $publicId)->firstOrFail();
    }

    private function render(Customer $customer, ?string $token, ?string $message = null): Response
    {
        $page = Inertia::render('App/Customers/LoyaltyCard', [
            'customer' => [
                'public_id' => $customer->public_id,
                'full_name' => $customer->full_name,
            ],
            'card' => $this->payload($customer->loyaltyCard()->first()),
            'token' => $token,
            'loyaltyPending' => 'Las reglas de puntos, vencimientos y canjes permanecen pendientes de decisión.',
        ]);

        if ($message !== null) {
            $page->with($token === null ? 'error' : 'success', $message);
        }

        return $page;
    }

    /** @return array<string, mixed>|null */
    private function payload(?LoyaltyCard $card): ?array
    {
        if ($card === null) {
            return null;
        }

        return [
            'public_id' => $card->public_id,
            'token_hint' => $card->token_hint,
            'issued_at' => $card->issued_at?->toDayDateTimeString(),
            'rotated_at' => $card->rotated_at?->toDayDateTimeString(),
            'merged_customer_count' => count($card->merged_customer_ids ?? []),
        ];
    }

    private function unavailable(Request $request, Customer $customer, string $message): Response
    {
        return Inertia::render('App/Customers/LoyaltyCard', [
            'customer' => [
                'public_id' => $customer->public_id,
                'full_name' => $customer->full_name,
            ],
            'card' => null,
            'token' => null,
            'loyaltyPending' => $message,
        ])->with('error', $message);
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('loyalty_cards');
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
