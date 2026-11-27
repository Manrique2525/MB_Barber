<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'customer_id', 'token_hash', 'token_hint', 'merged_customer_ids', 'rotated_at'])]
class LoyaltyCard extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected function casts(): array
    {
        return [
            'merged_customer_ids' => 'array',
            'issued_at' => 'datetime',
            'rotated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(LoyaltyAccount::class, 'card_id');
    }
}
