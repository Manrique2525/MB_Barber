<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CustomerMergeService
{
    public function merge(
        Customer $source,
        Customer $destination,
        string $reason,
        ?string $idempotencyKey = null,
    ): Customer {
        if (! Schema::hasColumn('customers', 'merged_into_customer_id')) {
            throw new CustomerMergeBlockedException('La fusión no está disponible en esta instalación.');
        }

        $tenantId = app(TenantContext::class)->tenantId();

        return DB::transaction(function () use ($source, $destination, $reason, $idempotencyKey, $tenantId): Customer {
            $ids = [$source->id, $destination->id];
            sort($ids);

            $locked = Customer::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (! $locked->has($source->id) || ! $locked->has($destination->id)) {
                throw new CustomerMergeBlockedException('Uno de los perfiles no existe en esta organización.');
            }

            $source = $locked->get($source->id);
            $destination = $locked->get($destination->id);

            if ((int) $source->tenant_id !== $tenantId || (int) $destination->tenant_id !== $tenantId) {
                throw new CustomerMergeBlockedException('No se pueden fusionar perfiles de otra organización.');
            }

            if ($source->merged_into_customer_id !== null) {
                $canonicalSource = $this->canonical($source);

                if ($canonicalSource->id === $destination->id || $canonicalSource->id === $this->canonical($destination)->id) {
                    return $canonicalSource;
                }

                throw new CustomerMergeBlockedException('El perfil de origen ya fue fusionado con otro destino.');
            }

            $destination = $this->canonical($destination);

            if ($source->id === $destination->id) {
                return $destination;
            }

            $this->assertGlobalIdentityCanBeMerged($source, $destination);
            $this->moveOperationalRelations($source, $destination);
            $this->preserveCardTraceability($source, $destination);

            $source->merged_into_customer_id = $destination->id;
            $source->save();

            AuditLogger::log('customer.merge.succeeded', 'customers', 'success', auditable: $destination, context: [
                'source_public_id' => $source->public_id,
                'destination_public_id' => $destination->public_id,
                'reason' => $reason,
                'idempotency_key' => $idempotencyKey,
            ]);

            return $destination;
        });
    }

    private function canonical(Customer $customer): Customer
    {
        $visited = [];

        while ($customer->merged_into_customer_id !== null) {
            if (isset($visited[$customer->id])) {
                throw new CustomerMergeBlockedException('Se detectó un ciclo de fusiones.');
            }

            $visited[$customer->id] = true;

            $next = Customer::query()
                ->whereKey($customer->merged_into_customer_id)
                ->lockForUpdate()
                ->first();

            if ($next === null) {
                throw new CustomerMergeBlockedException('La cadena de fusiones apunta a un perfil inexistente.');
            }

            $customer = $next;
        }

        return $customer;
    }

    private function assertGlobalIdentityCanBeMerged(Customer $source, Customer $destination): void
    {
        if ($source->user_id !== null && $destination->user_id !== null && $source->user_id !== $destination->user_id) {
            throw new CustomerMergeBlockedException(
                'Los perfiles tienen cuentas globales distintas. La vinculación requiere una decisión pendiente.',
            );
        }

        if ($source->user_id !== null && $destination->user_id === null) {
            throw new CustomerMergeBlockedException(
                'Selecciona como destino el perfil vinculado a la cuenta global.',
            );
        }
    }

    private function moveOperationalRelations(Customer $source, Customer $destination): void
    {
        if (! Schema::hasTable('appointments')) {
            return;
        }

        DB::table('appointments')
            ->where('tenant_id', $destination->tenant_id)
            ->where('customer_id', $source->id)
            ->update(['customer_id' => $destination->id]);
    }

    private function preserveCardTraceability(Customer $source, Customer $destination): void
    {
        if (! Schema::hasTable('loyalty_cards') || ! Schema::hasColumn('loyalty_cards', 'merged_customer_ids')) {
            return;
        }

        $sourceCard = LoyaltyCard::query()->where('customer_id', $source->id)->first();
        $destinationCard = LoyaltyCard::query()->where('customer_id', $destination->id)->first();

        if ($sourceCard !== null && $destinationCard !== null) {
            throw new CustomerMergeBlockedException(
                'Ambos perfiles tienen tarjeta. La consolidación de saldos requiere una decisión pendiente.',
            );
        }

        $card = $sourceCard ?? $destinationCard;

        if ($card === null) {
            return;
        }

        $mergedIds = $card->merged_customer_ids ?? [];
        $mergedIds[] = $source->id;

        $card->update([
            'customer_id' => $destination->id,
            'merged_customer_ids' => array_values(array_unique($mergedIds)),
        ]);
    }
}
