<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'barber_id',
])]
class BarberBookingLock extends Model
{
    use BelongsToTenant, HasFactory;

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }
}
