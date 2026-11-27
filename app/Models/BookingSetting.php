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
    'slot_interval_minutes',
    'min_booking_notice_minutes',
    'max_booking_horizon_days',
    'cancellation_window_minutes',
    'no_show_tolerance_minutes',
    'allow_public_booking',
    'default_assignment_mode',
    'allow_midnight_crossing',
    'is_active',
])]
class BookingSetting extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $attributes = [
        'slot_interval_minutes' => 15,
        'min_booking_notice_minutes' => 120,
        'max_booking_horizon_days' => 60,
        'cancellation_window_minutes' => 120,
        'no_show_tolerance_minutes' => 15,
        'allow_public_booking' => false,
        'default_assignment_mode' => 'manual',
        'allow_midnight_crossing' => false,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'scope_key' => 'integer',
            'slot_interval_minutes' => 'integer',
            'min_booking_notice_minutes' => 'integer',
            'max_booking_horizon_days' => 'integer',
            'cancellation_window_minutes' => 'integer',
            'no_show_tolerance_minutes' => 'integer',
            'allow_public_booking' => 'boolean',
            'allow_midnight_crossing' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
