<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'rate_to_usd',
    ];

    protected function casts(): array
    {
        return [
            'rate_to_usd' => 'decimal:6',
        ];
    }

    public function convertTo(float $amount, string $toCurrency): float
    {
        if ($this->code === $toCurrency) {
            return $amount;
        }

        $toCurrencyModel = self::where('code', $toCurrency)->first();
        if (!$toCurrencyModel) {
            return $amount;
        }

        // Convert to USD first, then to target currency
        $amountInUsd = $amount / $this->rate_to_usd;
        return round($amountInUsd * $toCurrencyModel->rate_to_usd, 2);
    }
}
