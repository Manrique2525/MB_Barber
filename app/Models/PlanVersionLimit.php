<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class PlanVersionLimit extends Model
{
    use HasPublicId;

    protected $table = 'plan_version_limits';

    protected $fillable = [
        'public_id',
        'plan_version_id',
        'feature_key',
        'limit_value',
        'limit_unit',
        'enforcement',
    ];

    protected function casts(): array
    {
        return [
            'limit_value' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PlanVersionLimit $limit): void {
            $version = $limit->version()->first();

            if ($version === null || (string) $version->status !== 'draft') {
                throw new RuntimeException('Los límites sólo pueden registrarse en versiones borrador.');
            }
        });

        static::updating(function (): void {
            throw new RuntimeException('Los límites de una versión no pueden modificarse.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Los límites de una versión no pueden eliminarse.');
        });
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class, 'plan_version_id');
    }
}
