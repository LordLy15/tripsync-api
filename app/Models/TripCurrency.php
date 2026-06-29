<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripCurrency extends Model
{
    use HasFactory;

    protected $table = 'trip_currencies';

    protected $fillable = [
        'trip_id',
        'currency_code',
        'custom_rate',
    ];

    protected function casts(): array
    {
        return [
            'custom_rate' => 'decimal:6',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
