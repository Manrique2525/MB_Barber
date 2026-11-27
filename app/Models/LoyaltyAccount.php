<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'card_id', 'program_id'])]
class LoyaltyAccount extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    public function card(): BelongsTo
    {
        return $this->belongsTo(LoyaltyCard::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LoyaltyLedgerEntry::class, 'account_id');
    }

    public function pointLots(): HasMany
    {
        return $this->hasMany(LoyaltyPointLot::class, 'account_id');
    }
}
