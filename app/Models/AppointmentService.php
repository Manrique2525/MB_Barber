<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'appointment_id',
    'service_id',
    'sort_order',
    'service_name_snapshot',
    'duration_minutes_snapshot',
    'price_minor_snapshot',
    'tax_included_snapshot',
    'buffer_before_minutes_snapshot',
    'buffer_after_minutes_snapshot',
])]
class AppointmentService extends Model
{
    use BelongsToTenant, HasFactory;

    protected $attributes = [
        'sort_order' => 1,
        'price_minor_snapshot' => 0,
        'tax_included_snapshot' => true,
        'buffer_before_minutes_snapshot' => 0,
        'buffer_after_minutes_snapshot' => 0,
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'duration_minutes_snapshot' => 'integer',
            'price_minor_snapshot' => 'integer',
            'tax_included_snapshot' => 'boolean',
            'buffer_before_minutes_snapshot' => 'integer',
            'buffer_after_minutes_snapshot' => 'integer',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
