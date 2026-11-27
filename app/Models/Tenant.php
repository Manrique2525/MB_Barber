<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'slug', 'currency_code', 'currency_scale', 'timezone', 'is_active'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, HasPublicId;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'currency_scale' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function slugs(): HasMany
    {
        return $this->hasMany(TenantSlug::class);
    }

    public function currentSlug(): HasOne
    {
        return $this->hasOne(TenantSlug::class)->where('state', 'current');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class);
    }
}
