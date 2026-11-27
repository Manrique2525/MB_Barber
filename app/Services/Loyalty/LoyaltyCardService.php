<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Support\AuditLogger;
use App\Support\LoyaltyCardValidationResult;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class LoyaltyCardService
{
    /** @return array{card: LoyaltyCard, token: string|null} */
    public function issue(Customer $customer): array
    {
        $this->assertAvailable();

        return DB::transaction(function () use ($customer): array {
            $card = LoyaltyCard::query()
                ->where('customer_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if ($card !== null) {
                return ['card' => $card, 'token' => null];
            }

            $token = $this->newToken();
            $card = LoyaltyCard::query()->create([
                'tenant_id' => $customer->tenant_id,
                'customer_id' => $customer->id,
                'token_hash' => $this->hash($token),
                'token_hint' => $this->hint($token),
                'issued_at' => now(),
            ]);

            AuditLogger::log('loyalty_card.issued', 'loyalty', 'success', auditable: $card, context: [
                'public_id' => $card->public_id,
                'customer_public_id' => $customer->public_id,
            ]);

            return ['card' => $card, 'token' => $token];
        });
    }

    /** @return array{card: LoyaltyCard, token: string} */
    public function rotate(Customer $customer): array
    {
        $this->assertAvailable();

        return DB::transaction(function () use ($customer): array {
            $card = LoyaltyCard::query()
                ->where('customer_id', $customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $token = $this->newToken();
            $card->update([
                'token_hash' => $this->hash($token),
                'token_hint' => $this->hint($token),
                'rotated_at' => now(),
            ]);

            AuditLogger::log('loyalty_card.rotated', 'loyalty', 'success', auditable: $card, context: [
                'public_id' => $card->public_id,
                'customer_public_id' => $customer->public_id,
            ]);

            return ['card' => $card, 'token' => $token];
        });
    }

    /** @return array{customer_name: string, card_status: string}|null */
    public function lookup(string $token): ?array
    {
        if (! Schema::hasTable('loyalty_cards')) {
            return null;
        }

        $tenantId = app(TenantContext::class)->tenantId();

        if ($tenantId === null) {
            return null;
        }

        $card = LoyaltyCard::query()
            ->with('customer')
            ->where('token_hash', $this->hash($token))
            ->first();

        if ($card === null || (int) $card->tenant_id !== $tenantId) {
            return null;
        }

        $customer = $card->customer;

        if ($customer === null || (int) $customer->tenant_id !== $tenantId || ! $customer->is_active) {
            return null;
        }

        $customer = $this->canonicalCustomer($customer, $tenantId);

        if ($customer === null || ! $customer->is_active) {
            return null;
        }

        return [
            'customer_name' => $customer->full_name,
            'card_status' => LoyaltyCardValidationResult::STATUS_ACTIVE,
        ];
    }

    private function canonicalCustomer(Customer $customer, int $tenantId): ?Customer
    {
        if (! Schema::hasColumn('customers', 'merged_into_customer_id')) {
            return $customer;
        }

        $visited = [];

        while ($customer->merged_into_customer_id !== null) {
            $nextId = (int) $customer->merged_into_customer_id;

            if (isset($visited[$nextId])) {
                return null;
            }

            $visited[$nextId] = true;
            $next = Customer::query()->whereKey($nextId)->first();

            if ($next === null || (int) $next->tenant_id !== $tenantId) {
                return null;
            }

            $customer = $next;
        }

        return $customer;
    }

    private function assertAvailable(): void
    {
        if (! Schema::hasTable('loyalty_cards')) {
            throw new \RuntimeException('La tarjeta de lealtad no está disponible en esta instalación.');
        }
    }

    private function newToken(): string
    {
        return 'mbc_'.Str::random(48);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private function hint(string $token): string
    {
        return substr($token, -4);
    }
}
