<?php

namespace App\Support;

use App\Models\Tenant;
use App\Models\TenantSlug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantSlugService
{
    public function normalize(string $slug): string
    {
        return Str::slug(trim($slug));
    }

    public function isReserved(string $slug): bool
    {
        return in_array($this->normalize($slug), config('tenant.reserved_slugs', []), true);
    }

    public function assertAvailable(string $slug, ?int $tenantId = null): string
    {
        $slug = $this->normalize($slug);

        if ($slug === '') {
            $this->fail('El identificador del tenant es obligatorio.');
        }

        if ($this->isReserved($slug)) {
            $this->fail('Ese identificador está reservado por el sistema.');
        }

        $existing = TenantSlug::query()->where('slug', $slug)->first();

        if ($existing !== null && $existing->tenant_id !== $tenantId) {
            $this->fail('Ese identificador ya está en uso.');
        }

        return $slug;
    }

    public function registerCurrent(Tenant $tenant, string $slug): TenantSlug
    {
        $slug = $this->assertAvailable($slug, $tenant->id);

        return DB::transaction(function () use ($tenant, $slug): TenantSlug {
            $record = TenantSlug::query()->where('slug', $slug)->lockForUpdate()->first();

            if ($record !== null && $record->tenant_id !== $tenant->id) {
                $this->fail('Ese identificador ya está en uso.');
            }

            TenantSlug::query()
                ->where('tenant_id', $tenant->id)
                ->where('state', 'current')
                ->where('slug', '!=', $slug)
                ->update([
                    'state' => 'alias',
                    'retired_at' => now(),
                ]);

            if ($record === null) {
                $record = $tenant->slugs()->create([
                    'slug' => $slug,
                    'state' => 'current',
                ]);
            } else {
                $record->update([
                    'state' => 'current',
                    'retired_at' => null,
                ]);
            }

            $tenant->slug = $slug;
            $tenant->save();

            return $record;
        });
    }

    public function find(string $slug): ?TenantSlug
    {
        return TenantSlug::query()
            ->with('tenant')
            ->where('slug', $this->normalize($slug))
            ->first();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'slug' => $message,
        ]);
    }
}
