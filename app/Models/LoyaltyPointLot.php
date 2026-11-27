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
    'account_id',
    'ledger_entry_id',
    'original_points',
    'remaining_points',
    'status',
    'earned_at',
    'expires_at',
    'reversed_at',
    'expired_at',
    'consumed_at',
    'metadata',
])]
class LoyaltyPointLot extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_PARTIALLY_CONSUMED = 'partially_consumed';

    public const STATUS_CONSUMED = 'consumed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REVERSED = 'reversed';

    protected $attributes = [
        'status' => self::STATUS_AVAILABLE,
    ];

    protected function casts(): array
    {
        return [
            'original_points' => 'integer',
            'remaining_points' => 'integer',
            'earned_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'reversed_at' => 'immutable_datetime',
            'expired_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'metadata' => 'array',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(LoyaltyAccount::class, 'account_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(LoyaltyLedgerEntry::class, 'ledger_entry_id');
    }
}
