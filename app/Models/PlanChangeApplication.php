<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class PlanChangeApplication extends Model
{
    use HasPublicId;

    protected $table = 'plan_change_applications';

    protected $fillable = [
        'public_id',
        'plan_version_id',
        'scope',
        'effective_at',
        'notes',
        'created_by_platform_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Los registros de alcance no pueden modificarse.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Los registros de alcance no pueden eliminarse.');
        });
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class, 'plan_version_id');
    }
}
