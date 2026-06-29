<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\BalanceCalculator;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    use ApiResponse;

    protected BalanceCalculator $balanceCalculator;

    public function __construct(BalanceCalculator $balanceCalculator)
    {
        $this->balanceCalculator = $balanceCalculator;
    }

    public function csv(Request $request, int $tripId): StreamedResponse|JsonResponse
    {
        $trip = Trip::with(['expenses.payer', 'expenses.splits.user', 'members'])->find($tripId);

        if (!$trip) {
            return $this->notFound('Trip not found');
        }

        if (!$trip->isMember($request->user())) {
            return $this->error('You are not a member of this trip', 403);
        }

        $expenses = $trip->expenses()
            ->with(['payer', 'splits.user'])
            ->orderBy('created_at')
            ->get();

        $balances = $this->balanceCalculator->calculateBalances($trip);
        $settlements = $this->balanceCalculator->calculateSettlements($trip);

        $filename = sprintf(
            '%s_%s.csv',
            preg_replace('/[^a-zA-Z0-9]/', '_', $trip->name),
            now()->format('Y-m-d')
        );

        return response()->streamDownload(function () use ($expenses, $balances, $settlements, $trip) {
            $handle = fopen('php://output', 'w');

            // Header info
            fprintf($handle, "Trip Expense Report: %s\n", $trip->name);
            fprintf($handle, "Period: %s to %s\n", $trip->start_date, $trip->end_date);
            fprintf($handle, "Base Currency: %s\n", $trip->base_currency);
            fprintf($handle, "Generated: %s\n", now()->format('Y-m-d H:i:s'));
            fprintf($handle, "\n");

            // Expenses section
            fprintf($handle, "=== EXPENSES ===\n");
            fputcsv($handle, ['Date', 'Title', 'Category', 'Amount', 'Currency', 'Paid By', 'Split Among']);

            foreach ($expenses as $expense) {
                $splitUsers = $expense->splits->pluck('user.name')->implode(', ');
                fputcsv($handle, [
                    $expense->created_at->format('Y-m-d'),
                    $expense->title,
                    $expense->category,
                    $expense->amount,
                    $expense->currency,
                    $expense->payer->name,
                    $splitUsers,
                ]);
            }

            fprintf($handle, "\n");

            // Balances section
            fprintf($handle, "=== BALANCES ===\n");
            fputcsv($handle, ['Name', 'Total Paid', 'Total Owed', 'Net Balance']);

            foreach ($balances as $balance) {
                fputcsv($handle, [
                    $balance['name'],
                    number_format($balance['total_paid'], 2),
                    number_format($balance['total_owed'], 2),
                    number_format($balance['net_balance'], 2),
                ]);
            }

            fprintf($handle, "\n");

            // Settlements section
            if (!empty($settlements)) {
                fprintf($handle, "=== SETTLEMENTS ===\n");
                fputcsv($handle, ['From', 'To', 'Amount']);

                foreach ($settlements as $settlement) {
                    fputcsv($handle, [
                        $settlement['from_name'],
                        $settlement['to_name'],
                        number_format($settlement['amount'], 2),
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
