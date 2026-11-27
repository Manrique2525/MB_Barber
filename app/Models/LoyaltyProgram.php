<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'tenant_id',
    'name',
    'code',
    'description',
    'is_active',
    'points_expiry_months',
    'points_rule_version',
    'points_rate_num',
    'points_rate_den',
])]
class LoyaltyProgram extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'points_expiry_months' => 'integer',
            'points_rate_num' => 'integer',
            'points_rate_den' => 'integer',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(LoyaltyAccount::class, 'program_id');
    }

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(LoyaltyCard::class, 'loyalty_accounts', 'program_id', 'card_id');
    }

    public function ledgerEntries(): HasManyThrough
    {
        return $this->hasManyThrough(
            LoyaltyLedgerEntry::class,
            LoyaltyAccount::class,
            'program_id',
            'account_id',
            'id',
            'id',
        );
    }
}
