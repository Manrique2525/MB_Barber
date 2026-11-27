<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $context = app(TenantContext::class);

            if (! $context->hasTenant()) {
                throw new LogicException('Se requiere un contexto de tenant para consultar este modelo.');
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('tenant_id'),
                $context->tenantId(),
            );
        });

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if (! $context->hasTenant()) {
                return;
            }

            if (blank($model->tenant_id)) {
                $model->tenant_id = $context->tenantId();

                return;
            }

            if ((int) $model->tenant_id !== $context->tenantId()) {
                throw new LogicException('No se puede crear un registro en otro tenant.');
            }
        });

        static::updating(function (Model $model): void {
            if (! $model->isDirty('tenant_id')) {
                return;
            }

            $context = app(TenantContext::class);

            if (! $context->hasTenant()) {
                throw new LogicException('Se requiere un contexto de tenant para cambiar el tenant de un registro.');
            }

            $originalTenantId = $model->getOriginal('tenant_id');

            if ((int) $originalTenantId !== $context->tenantId() || (int) $model->tenant_id !== $context->tenantId()) {
                throw new LogicException('No se puede mover un registro a otro tenant.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
