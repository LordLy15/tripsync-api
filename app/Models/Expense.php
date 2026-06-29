<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    use HasFactory;

    const CATEGORIES = [
        'food',
        'transport',
        'accommodation',
        'ticket',
        'shopping',
        'other',
    ];

    protected $fillable = [
        'trip_id',
        'payer_id',
        'title',
        'amount',
        'currency',
        'category',
        'notes',
        'location_lat',
        'location_lng',
        'location_name',
        'receipt_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'location_lat' => 'decimal:8',
            'location_lng' => 'decimal:8',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class);
    }

    public function getSplitAmount(): float
    {
        $splitCount = $this->splits()->count();
        if ($splitCount === 0) {
            return (float) $this->amount;
        }
        return round((float) $this->amount / $splitCount, 2);
    }
}
