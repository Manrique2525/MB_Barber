<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\AppointmentIncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'appointment_id',
    'reported_by_user_id',
    'resolved_by_user_id',
    'type',
    'status',
    'description',
    'resolution_note',
    'resolved_at_utc',
])]
class AppointmentIncident extends Model
{
    /** @use HasFactory<AppointmentIncidentFactory> */
    use BelongsToTenant, HasFactory, HasPublicId;

    public const STATUS_OPEN = 'open';

    public const STATUS_RESOLVED = 'resolved';

    public const TYPE_DELAY = 'delay';

    public const TYPE_CUSTOMER_ABSENT = 'customer_absent';

    public const TYPE_BARBER_UNAVAILABLE = 'barber_unavailable';

    public const TYPE_SCHEDULE_CONFLICT = 'schedule_conflict';

    public const TYPE_SERVICE_ISSUE = 'service_issue';

    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_DELAY,
        self::TYPE_CUSTOMER_ABSENT,
        self::TYPE_BARBER_UNAVAILABLE,
        self::TYPE_SCHEDULE_CONFLICT,
        self::TYPE_SERVICE_ISSUE,
        self::TYPE_OTHER,
    ];

    public const TYPE_LABELS = [
        self::TYPE_DELAY => 'Retraso en la cita',
        self::TYPE_CUSTOMER_ABSENT => 'Cliente no se presentó',
        self::TYPE_BARBER_UNAVAILABLE => 'Barbero no disponible',
        self::TYPE_SCHEDULE_CONFLICT => 'Conflicto de horario',
        self::TYPE_SERVICE_ISSUE => 'Inconveniente con el servicio',
        self::TYPE_OTHER => 'Otro',
    ];

    protected $attributes = [
        'status' => self::STATUS_OPEN,
    ];

    protected function casts(): array
    {
        return [
            'resolved_at_utc' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /** @return list<array{value: string, label: string}> */
    public static function typeOptions(): array
    {
        return array_map(
            fn (string $type): array => [
                'value' => $type,
                'label' => self::TYPE_LABELS[$type] ?? $type,
            ],
            self::TYPES,
        );
    }
}
