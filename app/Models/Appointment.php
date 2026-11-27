<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'branch_id',
    'barber_id',
    'customer_id',
    'created_by_user_id',
    'created_by_type',
    'source',
    'status',
    'start_at_utc',
    'end_at_utc',
    'occupied_start_at_utc',
    'occupied_end_at_utc',
    'local_timezone',
    'total_duration_minutes',
    'total_buffer_before_minutes',
    'total_buffer_after_minutes',
    'total_price_minor',
    'currency_code',
    'notes',
    'cancellation_reason',
    'cancelled_at_utc',
    'no_show_at_utc',
    'completed_at_utc',
    'confirmed_at_utc',
    'checked_in_at_utc',
    'in_service_at_utc',
])]
class Appointment extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_CHECKED_IN = 'checked_in';

    public const STATUS_IN_SERVICE = 'in_service';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_NO_SHOW = 'no_show';

    public const SOURCE_PANEL_ADMIN = 'panel_admin';

    public const SOURCE_STAFF = 'staff';

    public const SOURCE_CLIENT = 'cliente';

    public const SOURCE_WALK_IN = 'walk_in';

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'total_buffer_before_minutes' => 0,
        'total_buffer_after_minutes' => 0,
        'total_price_minor' => 0,
    ];

    protected function casts(): array
    {
        return [
            'start_at_utc' => 'datetime',
            'end_at_utc' => 'datetime',
            'occupied_start_at_utc' => 'datetime',
            'occupied_end_at_utc' => 'datetime',
            'total_duration_minutes' => 'integer',
            'total_buffer_before_minutes' => 'integer',
            'total_buffer_after_minutes' => 'integer',
            'total_price_minor' => 'integer',
            'cancelled_at_utc' => 'datetime',
            'no_show_at_utc' => 'datetime',
            'completed_at_utc' => 'datetime',
            'confirmed_at_utc' => 'datetime',
            'checked_in_at_utc' => 'datetime',
            'in_service_at_utc' => 'datetime',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class);
    }
}
