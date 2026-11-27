<?php

namespace App\Services\Platform;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\TenantProvisioner;
use App\Support\TenantSlugService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PlatformOrganizationProvisioner
{
    public function __construct(
        private readonly TenantProvisioner $tenants,
        private readonly TenantSlugService $slugs,
    ) {}

    public function provision(string $name, string $slug, User $owner): Tenant
    {
        try {
            return DB::transaction(function () use ($name, $slug, $owner): Tenant {
                $slug = $this->slugs->assertAvailable($slug);
                $tenant = $this->tenants->provision($name, $slug);
                $membership = $this->tenants->createOwner($tenant, $owner);

                PlatformAuditLogger::record(
                    PlatformAuditLogger::ORGANIZATION_CREATED,
                    'platform.organizations',
                    context: [
                        'name' => $tenant->name,
                        'slug' => $tenant->slug,
                        'owner_user_id' => $owner->id,
                    ],
                    after: [
                        'public_id' => $tenant->public_id,
                        'slug' => $tenant->slug,
                        'is_active' => $tenant->is_active,
                        'membership_id' => $membership->id,
                    ],
                    entityType: 'tenant',
                    entityId: $tenant->public_id,
                    required: true,
                );

                return $tenant->load('currentSlug');
            });
        } catch (QueryException $exception) {
            throw new RuntimeException(
                'No fue posible crear la organización; verifica los datos únicos e inténtalo de nuevo.',
                previous: $exception,
            );
        }
    }
}
