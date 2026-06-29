<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseSplit extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_id',
        'user_id',
        'amount_owed',
        'amount_paid',
        'is_settled',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_owed' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'is_settled' => 'boolean',
            'settled_at' => 'datetime',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function settle(): void
    {
        $this->update([
            'is_settled' => true,
            'settled_at' => now(),
            'amount_paid' => $this->amount_owed,
        ]);
    }
}
