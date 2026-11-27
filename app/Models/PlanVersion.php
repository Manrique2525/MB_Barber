<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Services\Platform\PlanChangeScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class PlanVersion extends Model
{
    use HasPublicId;

    private const STATUS_VALUES = ['draft', 'published', 'discontinued'];

    private const PUBLICATION_FIELDS = [
        'status',
        'published_scope',
        'published_at',
        'published_by_platform_admin_id',
        'updated_at',
    ];

    private const DISCONTINUATION_FIELDS = [
        'status',
        'updated_at',
    ];

    protected $table = 'plan_versions';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'public_id',
        'plan_id',
        'version',
        'summary',
        'notes',
        'monthly_price_minor',
        'annual_price_minor',
        'currency_code',
        'billing_period',
        'status',
        'published_scope',
        'published_at',
        'created_by_platform_admin_id',
        'published_by_platform_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'monthly_price_minor' => 'integer',
            'annual_price_minor' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PlanVersion $version): void {
            if ((string) $version->status !== 'draft') {
                throw new RuntimeException('Las versiones sólo pueden crearse como borrador.');
            }
        });

        static::updating(function (PlanVersion $version): void {
            $originalStatus = (string) $version->getOriginal('status');
            $currentStatus = (string) $version->status;
            $dirty = array_keys($version->getDirty());

            if (! in_array($currentStatus, self::STATUS_VALUES, true)) {
                throw new RuntimeException('El estado de la versión no es válido.');
            }

            if ($originalStatus === 'discontinued') {
                throw new RuntimeException('Las versiones descontinuadas no pueden modificarse.');
            }

            if ($originalStatus === 'published') {
                $isDiscontinuation = $currentStatus === 'discontinued'
                    && array_diff($dirty, self::DISCONTINUATION_FIELDS) === [];

                if (! $isDiscontinuation) {
                    throw new RuntimeException('Las versiones publicadas no pueden modificarse.');
                }

                return;
            }

            $disallowed = array_diff($dirty, self::PUBLICATION_FIELDS);

            if ($disallowed !== []) {
                throw new RuntimeException('El contenido de una versión no puede modificarse después de crearse.');
            }

            $publicationFields = array_diff(self::PUBLICATION_FIELDS, ['updated_at']);
            $publicationChange = array_intersect($dirty, $publicationFields);
            $isPublication = $originalStatus === 'draft' && $currentStatus === 'published';

            if ($publicationChange !== [] && ! $isPublication) {
                throw new RuntimeException('La publicación sólo puede registrarse mediante el servicio de versionado.');
            }

            if (! $isPublication) {
                return;
            }

            if (! in_array((string) $version->published_scope, PlanChangeScopeService::values(), true)
                || $version->published_at === null
                || $version->published_by_platform_admin_id === null) {
                throw new RuntimeException('La publicación requiere alcance, fecha y administrador responsable.');
            }
        });

        static::deleting(function (): void {
            throw new RuntimeException('Las versiones de plan no pueden eliminarse.');
        });
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(PlanChangeApplication::class);
    }

    public function limits(): HasMany
    {
        return $this->hasMany(PlanVersionLimit::class);
    }

    public function scopeForPlan(Builder $query, Plan $plan): Builder
    {
        return $query->where('plan_id', $plan->id);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeCurrentPublished(Builder $query): Builder
    {
        return $query
            ->published()
            ->orderByDesc('version')
            ->orderByDesc('published_at')
            ->orderByDesc('public_id');
    }
}
