<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementProposal extends Model
{
    protected $fillable = [
        'trip_id',
        'from_user_id',
        'to_user_id',
        'proposed_amount',
        'actual_amount',
        'status',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'proposed_amount' => 'decimal:2',
            'actual_amount' => 'decimal:2',
            'settled_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function confirm(float $actualAmount): void
    {
        $this->update([
            'status' => 'confirmed',
            'actual_amount' => $actualAmount,
            'settled_at' => now(),
        ]);
    }

    public function reject(): void
    {
        $this->update(['status' => 'rejected']);
    }
}
