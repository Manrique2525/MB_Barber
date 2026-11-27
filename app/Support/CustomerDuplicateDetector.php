<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Support\Str;

final class CustomerDuplicateDetector
{
    /** @param array<string, mixed> $data
     * @return array<int, array<string, mixed>>
     */
    public function detect(array $data, ?int $excludeId = null): array
    {
        $email = EmailNormalizer::normalizeOrNull($data['email_normalized'] ?? null);
        $phone = filled($data['phone_e164'] ?? null) ? (string) $data['phone_e164'] : null;
        $name = $this->nameKey($data['first_name'] ?? null, $data['last_name'] ?? null);

        return Customer::query()
            ->when($excludeId !== null, fn ($query) => $query->whereKeyNot($excludeId))
            ->get(['id', 'public_id', 'first_name', 'last_name', 'email_normalized', 'phone_e164'])
            ->map(function (Customer $customer) use ($email, $phone, $name): ?array {
                $signals = [];

                if ($email !== null && $customer->email_normalized === $email) {
                    $signals[] = 'correo electrónico';
                }

                if ($phone !== null && $customer->phone_e164 === $phone) {
                    $signals[] = 'teléfono';
                }

                if ($name !== '' && $this->nameKey($customer->first_name, $customer->last_name) === $name) {
                    $signals[] = 'nombre';
                }

                if ($signals === []) {
                    return null;
                }

                return [
                    'public_id' => $customer->public_id,
                    'full_name' => trim($customer->first_name.' '.$customer->last_name),
                    'signals' => $signals,
                ];
            })
            ->filter()
            ->take(5)
            ->values()
            ->all();
    }

    private function nameKey(mixed $firstName, mixed $lastName): string
    {
        $value = trim((string) $firstName).' '.trim((string) $lastName);

        return Str::lower(Str::ascii(preg_replace('/\s+/', ' ', $value) ?? ''));
    }
}
