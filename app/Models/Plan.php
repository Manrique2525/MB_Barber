<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class Plan extends Model
{
    use HasPublicId;

    protected $table = 'plans';

    protected $fillable = [
        'public_id',
        'key',
        'name',
        'description',
        'status',
        'created_by_platform_admin_id',
    ];

    protected static function booted(): void
    {
        static::updating(function (Plan $plan): void {
            if ($plan->exists && $plan->isDirty('key')) {
                throw new RuntimeException('El identificador de un plan no puede modificarse.');
            }

            $originalStatus = (string) $plan->getOriginal('status');
            $dirty = array_keys($plan->getDirty());

            if ($originalStatus === 'discontinued') {
                throw new RuntimeException('Un plan descontinuado no puede modificarse.');
            }

            if ($plan->isDirty('status')
                && ! in_array((string) $plan->status, ['draft', 'active', 'archived', 'discontinued'], true)) {
                throw new RuntimeException('El estado del plan no es válido.');
            }

            if ($originalStatus === 'archived'
                && array_diff($dirty, ['status', 'updated_at']) !== []) {
                throw new RuntimeException('Un plan archivado no puede modificarse.');
            }
        });
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PlanVersion::class);
    }
}
