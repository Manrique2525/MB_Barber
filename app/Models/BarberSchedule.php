<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'branch_id',
    'barber_id',
    'day_of_week',
    'start_time_local',
    'end_time_local',
    'crosses_midnight',
    'is_active',
    'effective_from',
    'effective_until',
])]
class BarberSchedule extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $attributes = [
        'crosses_midnight' => false,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'crosses_midnight' => 'boolean',
            'is_active' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }
}
