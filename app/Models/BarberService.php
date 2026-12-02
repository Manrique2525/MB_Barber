<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BarberService extends Pivot
{
    protected $table = 'barber_services';

    protected $fillable = [
        'tenant_id',
        'barber_id',
        'service_id',
    ];

    use BelongsToTenant;

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
