<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Trip;
use App\Models\TripCurrency;

class BalanceCalculator
{
    public function calculateBalances(Trip $trip): array
    {
        $members = $trip->members()->get();
        $memberIds = $members->pluck('id')->toArray();
        $baseCurrency = $trip->base_currency;

        // Initialize balances for each member
        $balances = [];
        foreach ($memberIds as $userId) {
            $member = $members->find($userId);
            $balances[$userId] = [
                'user_id' => $userId,
                'name' => $member?->name ?? 'Unknown',
                'total_paid' => 0,
                'total_owed' => 0,
                'net_balance' => 0,
            ];
        }

        // Get all expenses with splits for this trip
        $expenses = $trip->expenses()
            ->with(['splits.user', 'payer'])
            ->get();

        foreach ($expenses as $expense) {
            $convertedAmount = $this->convertToBaseCurrency(
                (float) $expense->amount,
                $expense->currency,
                $baseCurrency,
                $trip
            );

            // Add to payer's total_paid
            if (isset($balances[$expense->payer_id])) {
                $balances[$expense->payer_id]['total_paid'] += $convertedAmount;
            }

            // Distribute to each split
            foreach ($expense->splits as $split) {
                if (isset($balances[$split->user_id])) {
                    $convertedOwed = $this->convertToBaseCurrency(
                        (float) $split->amount_owed,
                        $expense->currency,
                        $baseCurrency,
                        $trip
                    );
                    $balances[$split->user_id]['total_owed'] += $convertedOwed;
                }
            }
        }

        // Calculate net balance
        foreach ($balances as $userId => &$balance) {
            $balance['total_paid'] = round($balance['total_paid'], 2);
            $balance['total_owed'] = round($balance['total_owed'], 2);
            $balance['net_balance'] = round($balance['total_paid'] - $balance['total_owed'], 2);
        }

        return array_values($balances);
    }

    public function calculateSettlements(Trip $trip): array
    {
        $balances = collect($this->calculateBalances($trip));

        $debtors = $balances->filter(fn($b) => $b['net_balance'] < 0)->sortBy('net_balance')->values()->toArray();
        $creditors = $balances->filter(fn($b) => $b['net_balance'] > 0)->sortByDesc('net_balance')->values()->toArray();

        $settlements = [];

        foreach ($debtors as $debtor) {
            $remainingDebt = abs($debtor['net_balance']);

            foreach ($creditors as $creditorIndex => &$creditor) {
                if ($remainingDebt <= 0) {
                    break;
                }

                $credit = $creditor['net_balance'];

                if ($credit > 0) {
                    $settlementAmount = min($remainingDebt, $credit);

                    $settlements[] = [
                        'from_user_id' => $debtor['user_id'],
                        'from_name' => $debtor['name'],
                        'to_user_id' => $creditor['user_id'],
                        'to_name' => $creditor['name'],
                        'amount' => round($settlementAmount, 2),
                    ];

                    // Update remaining amounts
                    $remainingDebt -= $settlementAmount;
                    $creditor['net_balance'] -= $settlementAmount;
                }
            }
        }

        return $settlements;
    }

    protected function convertToBaseCurrency(
        float $amount,
        string $fromCurrency,
        string $toCurrency,
        Trip $trip
    ): float {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        // Check for custom rate first
        $customRate = TripCurrency::where('trip_id', $trip->id)
            ->where('currency_code', $fromCurrency)
            ->first();

        if ($customRate) {
            // Custom rate is already relative to base currency
            return round($amount * $customRate->custom_rate, 2);
        }

        // Use default currency rates
        $fromRate = CurrencyService::getRate($fromCurrency);
        $toRate = CurrencyService::getRate($toCurrency);

        if ($fromRate && $toRate) {
            // Convert through USD
            $amountInUsd = $amount / $fromRate;
            return round($amountInUsd * $toRate, 2);
        }

        // Fallback: assume 1:1
        return $amount;
    }
}
