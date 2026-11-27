<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'target_type',
    'barber_id',
    'service_id',
    'calculation_type',
    'fixed_amount_minor',
    'rate_bps',
    'is_active',
])]
class CommissionRule extends Model
{
    use BelongsToTenant, HasPublicId;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'fixed_amount_minor' => 'integer',
            'rate_bps' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
